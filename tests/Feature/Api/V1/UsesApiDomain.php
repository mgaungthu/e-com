<?php

namespace Tests\Feature\Api\V1;

trait UsesApiDomain
{
    private function apiUrl(string $path): string
    {
        return 'https://'.config('app.api_domain').'/v1/'.$path;
    }
}
