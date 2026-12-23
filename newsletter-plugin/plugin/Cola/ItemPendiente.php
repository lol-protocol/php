<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Cola;

use DateTimeImmutable;

/** Una novedad en cola (`queue_item`, docs/02, §3). Solo lleva la referencia al contenido, nunca el contenido ni la persona. */
final class ItemPendiente
{
    public function __construct(
        public readonly int $id,
        public readonly string $refContenido,
        public readonly DateTimeImmutable $creadoAt,
    ) {
    }
}
