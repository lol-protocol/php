<?php

namespace Tests\Http;

use DefamatoryContentReview\Http\TextMarks;
use PHPUnit\Framework\TestCase;
use Tests\Support\Paths;

class TextMarksTest extends TestCase
{
    public function testLabelsAnAccusationAndAnInsultInEitherLanguage(): void
    {
        $this->assertSame(['insulto', 'acusación de delito'], TextMarks::of('Ese hombre es un ladrón y una estafa.', Paths::config(), ['spa', 'eng'])['marks']);
        $this->assertSame(['insulto', 'accusation of a crime'], TextMarks::of('He is a thief and a fraud.', Paths::config(), ['spa', 'eng'])['marks']);
    }

    public function testATextWithNothingToMarkIsApproved(): void
    {
        $this->assertSame(['decision' => 'approve', 'marks' => []], TextMarks::of('Quiero que retiren la foto de mi abuela.', Paths::config(), ['spa', 'eng']));
    }

    public function testTheReviewersAreReusedWithoutCarryingOneTextIntoTheNext(): void
    {
        $this->assertNotSame([], TextMarks::of('Es un ladrón.', Paths::config(), ['spa'])['marks']);
        $this->assertSame([], TextMarks::of('Hola.', Paths::config(), ['spa'])['marks']);
        $this->assertSame(TextMarks::of('Es un ladrón.', Paths::config(), ['spa']), TextMarks::of('Es un ladrón.', Paths::config(), ['spa']));
    }

    public function testALongTextIsReviewedInPieces(): void
    {
        $largo = str_repeat('Juan nació en Concepción en 1923, hijo de agricultores. ', 80) . "\n\nFue un ladrón.";

        $this->assertContains('insulto', TextMarks::of($largo, Paths::config(), ['spa'])['marks']);
    }
}
