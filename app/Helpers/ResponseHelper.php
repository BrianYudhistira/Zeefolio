<?php

namespace App\Helpers;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class ResponseHelper
{
    /**
     * Return a standardized success JSON response.
     *
     * @param  array<string, mixed>  $meta
     */
    public static function success(
        mixed $data = null,
        string $message = 'Success',
        int $status = Response::HTTP_OK,
        array $meta = [],
    ): JsonResponse {
        return self::json(
            success: true,
            message: $message,
            status: $status,
            data: $data,
            meta: $meta,
        );
    }

    /**
     * Return a standardized error JSON response for any HTTP status code.
     *
     * @param  array<string, mixed>  $meta
     */
    public static function error(
        string $message = 'An error occurred',
        int $status = Response::HTTP_BAD_REQUEST,
        mixed $errors = null,
        array $meta = [],
    ): JsonResponse {
        return self::json(
            success: false,
            message: $message,
            status: $status,
            errors: $errors,
            meta: $meta,
        );
    }

    /**
     * Return a paginated success JSON response.
     */
    public static function paginated(
        Paginator|LengthAwarePaginator $paginator,
        string $message = 'Success',
        mixed $items = null,
    ): JsonResponse {
        $meta = [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'has_more' => $paginator->hasMorePages(),
        ];

        if ($paginator instanceof LengthAwarePaginator) {
            $meta['last_page'] = $paginator->lastPage();
            $meta['total'] = $paginator->total();
            $meta['from'] = $paginator->firstItem();
            $meta['to'] = $paginator->lastItem();
        }

        return self::success(
            data: $items ?? $paginator->items(),
            message: $message,
            status: Response::HTTP_OK,
            meta: $meta,
        );
    }

    /**
     * Build the standardized JSON response payload.
     *
     * @param  array<string, mixed>  $meta
     */
    protected static function json(
        bool $success,
        string $message,
        int $status,
        mixed $data = null,
        mixed $errors = null,
        array $meta = [],
    ): JsonResponse {
        $payload = [
            'success' => $success,
            'message' => $message,
        ];

        if ($data !== null) {
            $payload['data'] = $data;
        }

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $status);
    }
}
