<?php

declare(strict_types=1);

namespace App\Support\Operacion;

use App\Support\Nucleo\ServiceLocator;
use App\Support\Operacion\Apm\Envio;
use App\Support\Operacion\Apm\Registros;
use App\Support\Operacion\Apm\Transacciones;

/**
 * @deprecated Sin uso desde que se comprobó (2026-11-07): ningún código del repositorio llama a esta clase, ni
 *             las variables APM_* de .env.example tienen efecto en otra parte. Se conserva como referencia,
 *             no se borra.
 */
class APM
{
    use Transacciones;
    use Registros;
    use Envio;

    private static ?APM $instance = null;
    private bool $enabled = false;
    /** @var array<string, mixed> */
    private array $config = [];
    /** @var array<int|string, array<string, mixed>> */
    private array $transactions = [];
    /** @var list<array<string, mixed>> */
    private array $errors = [];

    private function __construct()
    {
        $this->enabled = getenv('APM_ENABLED') === 'true';
        $this->config = [
            'service_name' => getenv('APM_SERVICE_NAME') ?: 'php-app',
            'environment' => getenv('APM_ENVIRONMENT') ?: 'development',
            'sample_rate' => self::sampleRate(getenv('APM_SAMPLE_RATE')),
            'endpoint' => getenv('APM_ENDPOINT') ?: '',
            'api_key' => getenv('APM_API_KEY') ?: '',
        ];

        if ($this->enabled) {
            register_shutdown_function([$this, 'flush']);
        }
    }

    /**
     * APM_SAMPLE_RATE, de 0 a 1: 0 es «no muestrear nada» y 1 «todo». Sin la variable (o vacía, o con algo que no es un
     * número) se muestrea todo. `(float)getenv(...) ?: 1.0` convertía el 0 en 1.0, justo lo contrario de lo pedido.
     */
    private static function sampleRate(string|false $valor): float
    {
        if ($valor === false || !is_numeric($valor)) {
            return 1.0;
        }

        return max(0.0, min(1.0, (float)$valor));
    }

    public static function getInstance(): APM
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
}
