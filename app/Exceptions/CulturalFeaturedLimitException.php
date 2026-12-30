<?php

namespace App\Exceptions;

/**
 * CR-008 — objava sa isticanjem bi prešla limit od tri javna istaknuta događaja.
 */
class CulturalFeaturedLimitException extends CulturalEventDomainException
{
    public const PUBLISH_MESSAGE = 'Trenutno su istaknuta tri događaja. Novi događaj možete objaviti bez isticanja ili odustati i osloboditi jedno mjesto.';
}
