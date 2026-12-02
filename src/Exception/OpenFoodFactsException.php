<?php

namespace App\Exception;

/**
 * Raised when Open Food Facts cannot be reached or answers with a server error.
 * A product that simply does not exist is not an error: the client returns null.
 */
final class OpenFoodFactsException extends \RuntimeException
{
}
