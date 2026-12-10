<?php

namespace App\Modules\Dashboard\Services;

/**
 * Escritor ZIP mínimo sin depender de la extensión ZipArchive.
 *
 * Los archivos se almacenan sin compresión (método "store"), suficiente para
 * generar libros XLSX en entornos donde la extensión zip no está disponible.
 */
class SimpleZip
{
    private string $contenido = '';

    /**
     * @var array<int,array{nombre:string,crc:int,tamano:int,offset:int}>
     */
    private array $entradas = [];

    public function addFromString(string $nombre, string $contenido): void
    {
        $offset = strlen($this->contenido);
        $crc = crc32($contenido);
        $tamano = strlen($contenido);
        $largoNombre = strlen($nombre);

        $this->contenido .= pack(
            'VvvvvvVVVvv',
            0x04034b50,
            20,
            0,
            0,
            0,
            0,
            $crc,
            $tamano,
            $tamano,
            $largoNombre,
            0,
        ).$nombre.$contenido;

        $this->entradas[] = [
            'nombre' => $nombre,
            'crc' => $crc,
            'tamano' => $tamano,
            'offset' => $offset,
        ];
    }

    public function save(string $ruta): void
    {
        $directorio = '';

        foreach ($this->entradas as $entrada) {
            $directorio .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014b50,
                20,
                20,
                0,
                0,
                0,
                0,
                $entrada['crc'],
                $entrada['tamano'],
                $entrada['tamano'],
                strlen($entrada['nombre']),
                0,
                0,
                0,
                0,
                0,
                $entrada['offset'],
            ).$entrada['nombre'];
        }

        $cantidad = count($this->entradas);
        $fin = pack(
            'VvvvvVVv',
            0x06054b50,
            0,
            0,
            $cantidad,
            $cantidad,
            strlen($directorio),
            strlen($this->contenido),
            0,
        );

        if (file_put_contents($ruta, $this->contenido.$directorio.$fin) === false) {
            throw new \RuntimeException('No se pudo escribir el archivo Excel.');
        }
    }
}
