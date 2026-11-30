<?php

namespace Tests\Libraries\LLM\Engine\WebIQ\Tools;

use App\Libraries\LLM\Engine\WebIQ\Tools\WebIqCalculatorTool;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @covers \App\Libraries\LLM\Engine\WebIQ\Tools\WebIqCalculatorTool
 */
class WebIqCalculatorToolTest extends CIUnitTestCase
{
    private WebIqCalculatorTool $tool;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tool = new WebIqCalculatorTool();
    }

    public function testToolName(): void
    {
        $this->assertSame('calculator', $this->tool->getName());
    }

    public function testToolDescription(): void
    {
        $this->assertNotEmpty($this->tool->getDescription());
    }

    public function testParametersSchema(): void
    {
        $schema = $this->tool->getParametersSchema();
        $this->assertArrayHasKey('properties', $schema);
        $this->assertArrayHasKey('expression', $schema['properties']);
    }

    public function testBasicAddition(): void
    {
        $result = $this->tool->execute(['expression' => '2 + 3']);
        $this->assertSame('5', $result);
    }

    public function testBasicMultiplication(): void
    {
        $result = $this->tool->execute(['expression' => '6 * 7']);
        $this->assertSame('42', $result);
    }

    public function testPower(): void
    {
        $result = $this->tool->execute(['expression' => '2 ** 10']);
        $this->assertSame('1024', $result);
    }

    public function testSqrt(): void
    {
        $result = $this->tool->execute(['expression' => 'sqrt(144)']);
        $this->assertSame('12', $result);
    }

    public function testFloatResult(): void
    {
        $result = $this->tool->execute(['expression' => '10 / 3']);
        $this->assertStringContainsString('3.', $result);
    }

    public function testEmptyExpressionReturnsError(): void
    {
        $result = $this->tool->execute([]);
        $this->assertStringContainsString('Error', $result);
    }
}
