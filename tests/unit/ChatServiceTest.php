<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use App\Services\ChatService;
use App\Models\ChatModel;
use App\Models\UsageLogModel;

/**
 * @internal
 */
final class ChatServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $namespace   = 'App';

    protected function setUp(): void
    {
        parent::setUp();
        (new ChatModel())->truncate();
        (new UsageLogModel())->truncate();
        config('ChatIgniter')->openRouterApiKey = '';
        config('ChatIgniter')->guestQueryLimit = 1;
    }

    public function testCanExecuteQueryGuestLimit(): void
    {
        $chatService = new ChatService();
        $guestId = 'ip_127.0.0.1';

        // Guest starts with limit 1 by default
        $this->assertTrue($chatService->canExecuteQuery($guestId, false));

        // Use 1 query
        $chatService->incrementUsage($guestId, false);

        // Second query should be blocked for guest
        $this->assertFalse($chatService->canExecuteQuery($guestId, false));

        // Logged-in user should always be allowed
        $this->assertTrue($chatService->canExecuteQuery('user_100', true));
    }

    public function testProcessPromptAndSaveRecord(): void
    {
        $chatService = new ChatService();
        $sessionId = 'sess_test_123';

        $result = $chatService->processPrompt('Hello AI!', 1, $sessionId, 'webiq');

        $this->assertArrayHasKey('id', $result);
        $this->assertArrayHasKey('conversation_id', $result);
        $this->assertSame('Hello AI!', $result['prompt']);
        $this->assertSame('webiq', $result['provider']);

        // Check DB entry
        $chatModel = new ChatModel();
        $record = $chatModel->find($result['id']);
        $this->assertNotNull($record);
        $this->assertSame('Hello AI!', $record['prompt']);
    }

    public function testSaveClientTurn(): void
    {
        $chatService = new ChatService();
        $sessionId = 'sess_client_turn';

        $result = $chatService->saveClientTurn(
            'What is 2+2?',
            '2+2 equals 4.',
            null,
            $sessionId,
            'local_js'
        );

        $this->assertArrayHasKey('id', $result);
        $this->assertSame('What is 2+2?', $result['prompt']);
        $this->assertSame('2+2 equals 4.', $result['response']);
        $this->assertSame('local_js', $result['provider']);
    }

    public function testGetConversationsAndThread(): void
    {
        $chatService = new ChatService();
        $sessionId = 'sess_history_test';

        // First prompt in new conversation
        $res1 = $chatService->processPrompt('First question', 5, $sessionId, 'webiq');
        $convId = $res1['conversation_id'];

        // Second prompt in same conversation thread
        $chatService->processPrompt('Second question', 5, $sessionId, 'webiq', $convId);

        // Fetch conversations list
        $conversations = $chatService->getConversations(5, $sessionId);
        $this->assertCount(1, $conversations);
        $this->assertSame($convId, $conversations[0]['conversation_id']);

        // Fetch thread messages
        $thread = $chatService->getConversationThread($convId, 5, $sessionId);
        $this->assertCount(2, $thread);
        $this->assertSame('First question', $thread[0]['prompt']);
        $this->assertSame('Second question', $thread[1]['prompt']);
    }

    public function testGetHistoryForExport(): void
    {
        $chatService = new ChatService();
        $sessionId = 'sess_export_test';

        $chatService->processPrompt('Q1', null, $sessionId, 'webiq');
        $chatService->processPrompt('Q2', null, $sessionId, 'webiq');

        $history = $chatService->getHistory(null, $sessionId);
        $this->assertCount(2, $history);
        $this->assertSame('Q1', $history[0]['prompt']);
        $this->assertSame('Q2', $history[1]['prompt']);
    }

    public function testConversationThreadIsScopedToOwner(): void
    {
        $chatService = new ChatService();
        $chatModel = new ChatModel();
        $conversationId = 'shared_conversation';

        $chatModel->insert([
            'user_id'         => 10,
            'conversation_id' => $conversationId,
            'session_id'      => 'session_user_10',
            'prompt'          => 'User 10 private prompt',
            'response'        => 'Private response',
            'provider'        => 'openrouter',
        ]);
        $chatModel->insert([
            'user_id'         => 20,
            'conversation_id' => $conversationId,
            'session_id'      => 'session_user_20',
            'prompt'          => 'User 20 prompt',
            'response'        => 'User 20 response',
            'provider'        => 'openrouter',
        ]);

        $ownerThread = $chatService->getConversationThread($conversationId, 10, 'session_user_10');
        $otherUserThread = $chatService->getConversationThread($conversationId, 20, 'session_user_20');
        $this->assertCount(1, $ownerThread);
        $this->assertSame('User 10 private prompt', $ownerThread[0]['prompt']);
        $this->assertSame('User 20 prompt', $otherUserThread[0]['prompt']);

        $legacyId = $chatModel->insert([
            'user_id'    => 10,
            'session_id' => 'session_user_10',
            'prompt'     => 'Legacy private prompt',
            'response'   => 'Private legacy response',
            'provider'   => 'openrouter',
        ]);

        $this->assertSame([], $chatService->getConversationThread('legacy_' . $legacyId, 20, 'session_user_20'));
        $this->assertSame([], $chatService->getConversationThread('legacy_' . $legacyId, null, 'guest_session'));
    }

    public function testCannotAppendToAnotherUsersConversation(): void
    {
        $service = new ChatService();
        $turn = $service->saveClientTurn('Private prompt', 'Private answer', 1, 'owner-session', 'local_js');

        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $service->saveClientTurn('Injected prompt', 'Injected answer', 2, 'other-session', 'local_js', $turn['conversation_id']);
    }

    public function testGuestsCannotReadAuthenticatedChatsWithSameSessionId(): void
    {
        $service = new ChatService();
        $turn = $service->saveClientTurn('Private prompt', 'Private answer', 1, 'same-session', 'local_js');

        $this->assertSame([], $service->getHistory(null, 'same-session'));
        $this->assertSame([], $service->getConversations(null, 'same-session'));
        $this->assertSame([], $service->getConversationThread($turn['conversation_id'], null, 'same-session'));
    }

    public function testZeroGuestLimitBlocksFirstQuery(): void
    {
        config('ChatIgniter')->guestQueryLimit = 0;
        $this->assertFalse((new ChatService())->canExecuteQuery('unused-ip', false));
    }

    public function testProviderFailureDoesNotSaveAChat(): void
    {
        config('ChatIgniter')->openRouterApiKey = '';
        try {
            (new ChatService())->processPrompt('Question', null, 'guest-session', 'openrouter');
            $this->fail('A missing API key must be reported.');
        } catch (\App\Libraries\LLM\ProviderException $e) {
            $this->assertStringContainsString('OPENROUTER_API_KEY', $e->getMessage());
        }
        $this->assertSame(0, (new ChatModel())->countAllResults());
    }

    public function testLegacyChatsRemainSeparateAndCanBeContinued(): void
    {
        $model = new ChatModel();
        $firstId = $model->insert(['session_id' => 'legacy-session', 'prompt' => 'First', 'response' => 'Answer']);
        $model->insert(['session_id' => 'legacy-session', 'prompt' => 'Second', 'response' => 'Answer']);
        $service = new ChatService();
        $this->assertCount(2, $service->getConversations(null, 'legacy-session'));

        $turn = $service->saveClientTurn('Follow-up', 'Answer', null, 'legacy-session', 'local_js', 'legacy_' . $firstId);
        $thread = $service->getConversationThread($turn['conversation_id'], null, 'legacy-session');
        $this->assertCount(2, $thread);
        $this->assertSame('First', $thread[0]['prompt']);
    }
}
