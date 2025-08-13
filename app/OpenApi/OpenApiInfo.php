<?php

namespace App\OpenApi;

/**
 * @OA\Info(
 *     title="Translations API",
 *     version="1.0.0",
 *     description="API for managing multilingual translations."
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="sanctum",
 *     type="apiKey",
 *     in="header",
 *     name="Authorization",
 *     description="Use: Bearer {token}"
 * )
 */
class OpenApiInfo
{
}
