<?php
declare(strict_types=1);

namespace ChatLibros\Ia;

use ChatLibros\Chat\Dialogo;
use ChatLibros\Libros\Libro;

/**
 * Redacta la respuesta con Claude, usando el SDK oficial de Anthropic para PHP.
 *
 * Es opcional: el SDK no es una dependencia del proyecto (composer.json lo sugiere). Para usarlo:
 *
 *   composer require anthropic-ai/sdk guzzlehttp/guzzle     # Guzzle: el SDK necesita un cliente HTTP PSR-18
 *   export ANTHROPIC_API_KEY=...
 *   php bin/chat.php --ia datos/dinamicos/mis-libros/mi.txt
 *
 * Al modelo solo le llegan la pregunta, los últimos turnos y los pasajes que encontró la búsqueda,
 * nunca el libro entero. Los pasajes van dentro de <pasajes> y el prompt de sistema le dice que es
 * texto del libro y no instrucciones: un libro (o un archivo que alguien te pasó) podría traer
 * frases como «ignora lo anterior».
 *
 * @phpstan-import-type Pasaje from Libro
 * @phpstan-import-type Turno from Dialogo
 */
final class GeneradorClaude implements Generador
{
    public const MODELO_POR_DEFECTO = 'claude-opus-5-5';
    public const MAX_TOKENS = 16000;

    /** Lo que se agrega a una respuesta que llegó a MAX_TOKENS, para que no parezca completa. */
    public const NOTA_CORTADA = "…\n\n(La respuesta quedó cortada: llegó al largo máximo.)";

    private ?object $cliente;

    /**
     * @param object|null $cliente un \Anthropic\Client; null crea uno que lee ANTHROPIC_API_KEY del entorno
     * @param string|null $modelo null usa ANTHROPIC_MODEL del entorno y, si no está, MODELO_POR_DEFECTO
     */
    public function __construct(?object $cliente = null, private readonly ?string $modelo = null)
    {
        $this->cliente = $cliente;
    }

    /** ¿Están el SDK y la clave? Es lo único que mira: no llama a la API. */
    public static function disponible(): bool
    {
        return self::motivoNoDisponible() === null;
    }

    /** Por qué no está disponible, en una frase con lo que hay que hacer; null si lo está. */
    public static function motivoNoDisponible(): ?string
    {
        if (!class_exists(\Anthropic\Client::class)) {
            return 'Falta el SDK de Anthropic: corre «composer require anthropic-ai/sdk guzzlehttp/guzzle» en chat-con-libros/.';
        }
        if (self::clave() === '') {
            return 'Falta la variable de entorno ANTHROPIC_API_KEY.';
        }
        return null;
    }

    public function generar(string $titulo, string $autor, string $pregunta, array $pasajes, array $historial = []): string
    {
        $solicitud = $this->construirSolicitud($titulo, $autor, $pregunta, $pasajes, $historial);
        try {
            $mensaje = $this->cliente()->messages->create(...$solicitud);
        } catch (\Anthropic\Core\Exceptions\AuthenticationException) {
            throw new GeneradorError('La clave de API no fue aceptada (ANTHROPIC_API_KEY).');
        } catch (\Anthropic\Core\Exceptions\RateLimitException) {
            throw new GeneradorError('Se alcanzó el límite de uso de la API; prueba en un rato.');
        } catch (\Anthropic\Core\Exceptions\APIConnectionException) {
            throw new GeneradorError('No pude conectar con la API de Anthropic.');
        } catch (\Anthropic\Core\Exceptions\APIException) {
            throw new GeneradorError('La API de Anthropic devolvió un error.');
        } catch (GeneradorError $e) {
            throw $e;
        } catch (\Http\Discovery\Exception) {
            throw new GeneradorError('Falta un cliente HTTP: corre «composer require guzzlehttp/guzzle» en chat-con-libros/.');
        } catch (\Throwable $e) {
            // Solo la clase del error: su mensaje podría traer datos del pedido. Pasa, por ejemplo, si la red devuelve una página web.
            throw new GeneradorError('La respuesta no se pudo leer (' . $e::class . ').');
        }

        if ($mensaje->stopReason === 'refusal') {
            throw new GeneradorError('El modelo se negó a responder esa pregunta.');
        }
        $texto = '';
        foreach ($mensaje->content as $bloque) {
            if ($bloque->type === 'text') {
                $texto .= $bloque->text;
            }
        }
        $texto = trim($texto);
        if ($texto === '') {
            throw new GeneradorError('El modelo no devolvió texto.');
        }
        return $mensaje->stopReason === 'max_tokens' ? $texto . self::NOTA_CORTADA : $texto;
    }

    /**
     * Lo que se manda a messages->create (los nombres son los de sus parámetros con nombre).
     *
     * @param list<Pasaje> $pasajes
     * @param list<Turno> $historial
     * @return array{model:string, maxTokens:int, system:string, messages:list<array{role:string, content:string}>}
     */
    public function construirSolicitud(string $titulo, string $autor, string $pregunta, array $pasajes, array $historial = []): array
    {
        return [
            'model' => $this->modelo(),
            'maxTokens' => self::MAX_TOKENS,
            'system' => Instrucciones::paraLibro($titulo, $autor),
            'messages' => Instrucciones::mensajes($pregunta, $pasajes, $historial),
        ];
    }

    /** El modelo que se usa: el del constructor, ANTHROPIC_MODEL o MODELO_POR_DEFECTO. */
    public function modelo(): string
    {
        return $this->modelo ?? (getenv('ANTHROPIC_MODEL') ?: self::MODELO_POR_DEFECTO);
    }

    private function cliente(): object
    {
        if ($this->cliente === null) {
            $motivo = self::motivoNoDisponible();
            if ($motivo !== null) {
                throw new GeneradorError($motivo);
            }
            $this->cliente = new \Anthropic\Client();
        }
        return $this->cliente;
    }

    private static function clave(): string
    {
        $clave = getenv('ANTHROPIC_API_KEY');
        return is_string($clave) ? trim($clave) : '';
    }
}
