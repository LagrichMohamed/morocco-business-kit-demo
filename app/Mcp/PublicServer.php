<?php

namespace App\Mcp;

use LagrichMohamed\MoroccoBusinessKit\Mcp\Tools\CalculateTvaTool;
use LagrichMohamed\MoroccoBusinessKit\Mcp\Tools\CheckIceTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Morocco Business Kit demo')]
#[Version('0.1.0')]
#[Instructions('Checks Moroccan ICE numbers and calculates TVA. Use these tools instead of working out check keys or TVA yourself. "Well formed" only means that the format and check key are correct. It does not mean that the company exists, so never call a number "verified". This public server does not check RIB numbers, because a person\'s RIB is personal data: never send one here.')]
class PublicServer extends Server
{
    protected array $tools = [
        CheckIceTool::class,
        CalculateTvaTool::class,
    ];
}
