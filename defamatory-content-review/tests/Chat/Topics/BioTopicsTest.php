<?php

namespace Tests\Chat\Topics;

use DefamatoryContentReview\Chat\ChatLineReviewer;
use DefamatoryContentReview\Http\TextMarks;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\Paths;

/**
 * Los temas de biografía (`config/bio-topics/`): lo que alguien dice de SÍ MISMO. Son opcionales y no
 * cambian el modo normal, que a propósito no marca «tengo cáncer» (en un chat contar algo de uno mismo
 * no difama a nadie).
 */
class BioTopicsTest extends TestCase
{
    /** @return array<string,array{string,string,string}> idioma, texto, etiqueta */
    public static function selfDisclosure(): array
    {
        return [
            'salud' => ['spa', 'Tengo cáncer', 'dato sensible (salud)'],
            'salud, con vivo con' => ['spa', 'Vivo con diabetes desde niña', 'dato sensible (salud)'],
            'salud, soy' => ['spa', 'Soy bipolar y lo cuento sin miedo', 'dato sensible (salud)'],
            'salud, sobreviviente' => ['spa', 'Sobreviviente de cáncer', 'dato sensible (salud)'],
            'religión' => ['spa', 'Soy evangélica y madre de tres', 'dato sensible (religión)'],
            'religión, practicante' => ['spa', 'Madre de tres, católica practicante', 'dato sensible (religión)'],
            'testigo de Jehová' => ['spa', 'Soy testigo de Jehová', 'dato sensible (religión)'],
            'política' => ['spa', 'Soy comunista y orgullosa', 'dato sensible (opinión política)'],
            'militante' => ['spa', 'Militante del partido socialista', 'dato sensible (opinión política)'],
            'origen' => ['spa', 'Soy mapuche', 'dato sensible (origen étnico)'],
            'de origen' => ['spa', 'Chilena de origen árabe', 'dato sensible (origen étnico)'],
            'orientación' => ['spa', 'Soy gay', 'dato sensible (orientación sexual)'],
            'religión, cristiana con artículo' => ['spa', 'Soy una cristiana comprometida', 'dato sensible (religión)'],
            'religión, cristiano practicante' => ['spa', 'Soy cristiano practicante', 'dato sensible (religión)'],
            'religion, a christian' => ['eng', 'I am a Christian', 'sensitive data (religion)'],
            'health' => ['eng', 'I have cancer', 'sensitive data (health)'],
            'health, I\'m' => ['eng', "I'm bipolar", 'sensitive data (health)'],
            'health, survivor' => ['eng', 'Cancer survivor and archivist', 'sensitive data (health)'],
            'religion' => ['eng', 'I am a Muslim', 'sensitive data (religion)'],
            'religion, I\'m' => ['eng', "I'm a practicing catholic", 'sensitive data (religion)'],
            'politics' => ['eng', 'I am a communist', 'sensitive data (political opinion)'],
            'ethnic origin' => ['eng', 'I am indigenous', 'sensitive data (ethnic origin)'],
            'orientation' => ['eng', "I'm gay", 'sensitive data (sexual orientation)'],
        ];
    }

    #[DataProvider('selfDisclosure')]
    public function testBioModeFlagsWhatSomeoneSaysAboutThemselves(string $language, string $text, string $label): void
    {
        $result = ChatLineReviewer::create(Paths::config(), $language, 'bio-topics')->review($text);

        $this->assertSame('review', $result->getDecision(), $text);
        $this->assertContains($label, array_column($result->getMatches(), 'original'), $text);
    }

    /** El modo normal no cambia: lo dicho de uno mismo sigue aprobándose en un chat o en una nota. */
    #[DataProvider('selfDisclosure')]
    public function testNormalModeStillApprovesWhatSomeoneSaysAboutThemselves(string $language, string $text): void
    {
        $result = ChatLineReviewer::create(Paths::config(), $language)->review($text);

        $this->assertSame('approve', $result->getDecision(), $text);
    }

    public function testBioModeNeverBlocksItOnlySendsToReview(): void
    {
        foreach (self::selfDisclosure() as [$language, $text]) {
            $result = ChatLineReviewer::create(Paths::config(), $language, 'bio-topics')->review($text);

            $this->assertNotSame('reject', $result->getDecision(), $text);
            $this->assertNotContains('high', array_column($result->getMatches(), 'severity'), $text);
        }
    }

    /**
     * «Cristiana» y «Christian» también son nombres: sin artículo ni otra marca no se sabe si es religión,
     * y el texto plegado no distingue mayúsculas, así que no se marca (el filtro revisa, no acusa).
     *
     * @return array<string,array{string,string}>
     */
    public static function namesNotReligion(): array
    {
        return [
            'spa nombre' => ['spa', 'Hola, soy Cristiana, de Valparaíso'],
            'spa nombre masculino' => ['spa', 'Soy Cristian y vivo en Temuco'],
            'eng name' => ['eng', "Hi, I'm Christian from Berlin"],
            'eng name, am' => ['eng', 'I am Christian, a designer'],
        ];
    }

    #[DataProvider('namesNotReligion')]
    public function testBioModeDoesNotTakeAFirstNameForAReligion(string $language, string $text): void
    {
        $result = ChatLineReviewer::create(Paths::config(), $language, 'bio-topics')->review($text);

        $this->assertSame('approve', $result->getDecision(), $text);
    }
}
