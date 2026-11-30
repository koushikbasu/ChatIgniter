<?php

namespace App\Services;

class LLMService
{
    /**
     * Determines if the Transformers.js client-side script module should be
     * included in the page.
     *
     * Always returns true — the module is inert (no download, no model load)
     * until the user explicitly selects "Transformers.js" from the provider
     * dropdown and clicks "Install Model". This ensures the install banner
     * works even when local_js isn't the default provider.
     *
     * @return bool
     */
    public static function isClientSide(): bool
    {
        return true;
    }
}
