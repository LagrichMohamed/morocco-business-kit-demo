<?php

use App\Mcp\PublicServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp', PublicServer::class)
    ->middleware('throttle:60,1')
    ->name('mcp');
