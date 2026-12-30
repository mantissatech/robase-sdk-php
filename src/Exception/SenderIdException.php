<?php

declare(strict_types=1);

namespace Robase\Exception;

/**
 * The sender ID cannot be used (HTTP 422). The type is sender_id_required,
 * sender_id_not_approved or sender_id_network_pending. Nothing is charged.
 */
final class SenderIdException extends RobaseException
{
}
