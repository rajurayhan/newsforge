<?php

declare(strict_types=1);

namespace App\Modules\Api\Contracts;

use App\Modules\Api\Data\ApiCaller;
use App\Modules\Api\Data\ApiRefusal;

/**
 * A resource that can publish one of its records (POST /api/v1/{path}/{id}/publish).
 * The spec lists the operation; the resource does the write as the key's creator.
 */
interface ApiPublishable
{
    /**
     * @param  array<string, mixed>  $data  validated publish parameters, if any
     * @return array<string, mixed>|null null when there is no such record
     *
     * @throws ApiRefusal
     */
    public function publish(string $id, array $data, ApiCaller $caller): ?array;
}
