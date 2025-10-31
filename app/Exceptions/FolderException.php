<?php

namespace App\Exceptions;

use Exception;

class FolderException extends Exception
{
    protected $code;
    protected $details;

    public function __construct(string $message, int $code = 400, array $details = [])
    {
        parent::__construct($message, $code);
        $this->details = $details;
    }

    /**
     * Get exception details.
     */
    public function getDetails(): array
    {
        return $this->details;
    }

    /**
     * Convert exception to array for JSON response.
     */
    public function toArray(): array
    {
        return [
            'success' => false,
            'message' => $this->getMessage(),
            'code' => $this->getCode(),
            'details' => $this->details
        ];
    }
}