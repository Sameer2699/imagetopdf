<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * A problem the user can understand and fix (bad file, missing program, impossible target...).
 * It is shown on the page as a plain message instead of an error screen.
 */
class ToolException extends \RuntimeException
{
    public function render(Request $request): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 422);
    }

    /** Run a tool; anything unexpected becomes a readable message instead of a 500 page. */
    public static function guard(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (ToolException|ValidationException|HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);

            throw new self('Something went wrong while processing the file: '.$e->getMessage(), 0, $e);
        }
    }
}
