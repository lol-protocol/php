<?php

namespace DefamatoryContentReview\Http;

use DefamatoryContentReview\Chat\{ChatLineResult, ChatLineReviewer, CombinedReview};
use DefamatoryContentReview\Language\LanguageRegistry;
use DefamatoryContentReview\Report\Messages;

/**
 * Endpoint HTTP de moderación de chat, sin framework: recibe el cuerpo JSON
 * `{"text": "…", "language": "spa"}` y responde la decisión de
 * ChatLineReviewer. public/moderar.php lo conecta a PHP; esta clase no toca
 * superglobales ni cabeceras, así se prueba sin servidor.
 *
 * Límites: sólo POST con `Content-Type: application/json` (así una página de
 * otro origen no puede mandarlo como formulario simple: el navegador exige
 * permiso CORS, que no se da), cuerpo de hasta MAX_BODY_BYTES, `text` de hasta
 * MAX_TEXT_CHARS caracteres (más de 2.000 se revisa por párrafos, ver LongText)
 * y `language` (opcional) un código soportado, siempre
 * de tres letras («es» responde 400). Además del pedido, el texto se revisa
 * siempre en `$alwaysLanguages` (los de la plataforma): el idioma lo elige quien
 * escribe, y no debe servir para colar nada. Errores: `{"error": {"code", "message"}}`.
 */
final class ModerationEndpoint
{
    public const MAX_BODY_BYTES = 65536;
    public const MAX_TEXT_CHARS = 10000;

    private readonly LanguageRegistry $registry;
    /** @var array<string,ChatLineReviewer> */
    private array $reviewers = [];

    /** @param list<string> $alwaysLanguages */
    public function __construct(private readonly string $configDir, private readonly string $defaultLanguage = 'spa', private readonly array $alwaysLanguages = ['spa', 'eng'])
    {
        $this->registry = LanguageRegistry::fromConfigDirectory($configDir);
    }

    /** @return array{status:int, headers:array<string,string>, body:array<string,mixed>} */
    public function handle(string $method, string $body, string $contentType = 'application/json', string $locale = Messages::DEFAULT_LOCALE): array
    {
        $fail = fn(int $status, string $code, array $args = [], array $headers = []): array => self::error($status, $code, $locale, $args, $headers, $this->messagesDir());
        if (strtoupper($method) !== 'POST') {
            return $fail(405, 'metodo_no_permitido', [], ['Allow' => 'POST']);
        }
        if (strtolower(trim(explode(';', $contentType)[0])) !== 'application/json') {
            return $fail(415, 'tipo_no_soportado');
        }
        if (strlen($body) > self::MAX_BODY_BYTES) {
            return $fail(413, 'cuerpo_demasiado_grande', [self::MAX_BODY_BYTES]);
        }
        $input = json_decode($body, true);
        if (!is_array($input) || !is_string($input['text'] ?? null)) {
            return $fail(400, 'texto_requerido');
        }
        if (mb_strlen($input['text']) > self::MAX_TEXT_CHARS) {
            return $fail(413, 'texto_demasiado_largo', [self::MAX_TEXT_CHARS]);
        }
        $language = $input['language'] ?? $this->defaultLanguage;
        if (!is_string($language) || !$this->registry->isSupported($language)) {
            return $fail(400, 'idioma_no_soportado');
        }
        $language = $this->registry->resolve($language);
        $checked = array_values(array_unique([$language, ...$this->alwaysLanguages]));
        $result = LongText::review($input['text'], fn(string $piece): ChatLineResult => CombinedReview::of(
            $piece,
            array_map(fn(string $code): ChatLineResult => $this->reviewer($code)->review($piece), $checked)
        ));

        return ['status' => 200, 'headers' => [], 'body' => ['language' => $language, 'checkedLanguages' => $checked] + self::present($result)];
    }

    /** El idioma de los mensajes de error para una cabecera Accept-Language. */
    public function negotiateLocale(string $acceptLanguage): string
    {
        return Messages::negotiate($acceptLanguage, $this->registry, $this->messagesDir());
    }

    private function messagesDir(): string
    {
        return rtrim($this->configDir, '/') . '/messages';
    }

    private function reviewer(string $language): ChatLineReviewer
    {
        return $this->reviewers[$language] ??= ChatLineReviewer::create($this->configDir, $language);
    }

    /** @return array<string,mixed> */
    private static function present(ChatLineResult $result): array
    {
        return [
            'decision' => $result->getDecision(),
            'censor' => $result->shouldCensor(),
            'contentTypes' => $result->getContentTypes(),
            'censored' => $result->censored(),
            'matches' => Findings::of($result->getMatches()),
        ];
    }

    /**
     * @param array<int,int> $args números del mensaje
     * @param array<string,string> $headers
     * @param string|null $messagesDir carpeta de mensajes (por omisión la del paquete)
     * @return array{status:int, headers:array<string,string>, body:array<string,mixed>}
     */
    public static function error(int $status, string $code, string $locale = Messages::DEFAULT_LOCALE, array $args = [], array $headers = [], ?string $messagesDir = null): array
    {
        $message = Messages::get('error.' . $code, $locale, $args, $messagesDir);

        return ['status' => $status, 'headers' => $headers, 'body' => ['error' => ['code' => $code, 'message' => $message]]];
    }
}
