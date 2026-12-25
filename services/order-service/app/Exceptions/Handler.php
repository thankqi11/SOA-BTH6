<?php

namespace App\Exceptions;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Laravel\Lumen\Exceptions\Handler as LumenHandler;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Pims\Common\Exceptions\ServiceApiException;
use Throwable;

class Handler extends LumenHandler
{
    protected $dontReport = [
        ServiceApiException::class,
        ValidationException::class,
        ModelNotFoundException::class,
        HttpExceptionInterface::class,
    ];

    public function render($request, Throwable $e)
    {
        if ($e instanceof ServiceApiException) {
            return response()->json($e->payload(), $e->status);
        }

        if ($e instanceof ValidationException) {
            return response()->json([
                'message' => 'Dữ liệu không hợp lệ.',
                'errors' => $e->errors(),
            ], 422);
        }

        if ($e instanceof ModelNotFoundException) {
            return response()->json(['message' => 'Không tìm thấy đơn hàng hoặc chi tiết đơn.'], 404);
        }

        if ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();
            $message = match ($status) {
                404 => 'Đường dẫn không tồn tại.',
                405 => 'Phương thức HTTP không được hỗ trợ.',
                default => $e->getMessage(),
            };
            return response()->json(['message' => $message], $status, $e->getHeaders());
        }

        return response()->json(['message' => 'Lỗi xử lý yêu cầu.'], 500);
    }
}
