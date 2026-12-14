<?php
/**
 * mqtt/mqtt_client.php — Klien MQTT 3.1.1 sederhana tanpa dependensi.
 *
 * Digunakan oleh:
 *   - mqtt/publish_mqtt.php   (server -> gelang, mis. perintah getar)
 *   - mqtt/subscribe_mqtt.php (gelang -> server, mis. dugaan jatuh / SOS)
 *
 * Cakupan: CONNECT, CONNACK, SUBSCRIBE, PUBLISH (QoS 0/1), PINGREQ, DISCONNECT.
 * Tidak memerlukan ext-mosquitto, php-mqtt/client, maupun composer.
 */

declare(strict_types=1);

class SigapMqttException extends RuntimeException
{
}

class SigapMqttClient
{
    /** @var resource|null */
    private $socket = null;
    private string $host;
    private int $port;
    private string $clientId;
    private int $keepAlive;
    private int $packetId = 0;

    public function __construct(string $host, int $port, string $clientId = '', int $keepAlive = 60)
    {
        $this->host = $host;
        $this->port = $port;
        $this->clientId = $clientId !== '' ? $clientId : ('sigap-' . getmypid() . '-' . bin2hex(random_bytes(3)));
        $this->keepAlive = max(5, $keepAlive);
    }

    /** Buka koneksi dan kirim CONNECT. */
    public function connect(float $timeout = 3.0): void
    {
        $errno  = 0;
        $errstr = '';
        $socket = @stream_socket_client(
            'tcp://' . $this->host . ':' . $this->port,
            $errno,
            $errstr,
            $timeout
        );
        if (!$socket) {
            throw new SigapMqttException(
                'Gagal terhubung ke broker ' . $this->host . ':' . $this->port . ' — ' . $errstr . ' (' . $errno . ')'
            );
        }

        stream_set_timeout($socket, 1, 0);
        $this->socket = $socket;

        // CONNECT: clean session, keep alive
        $variableHeader = $this->encodeString('MQTT')
            . chr(4)          // protocol level 3.1.1
            . chr(0x02)       // connect flags: clean session
            . pack('n', $this->keepAlive);
        $payload = $this->encodeString($this->clientId);

        $this->writePacket(1, $variableHeader . $payload);

        [$type, $body] = $this->readPacket();
        if ($type !== 2 || strlen($body) < 2) {
            throw new SigapMqttException('Respons CONNECT tidak valid (tipe paket ' . $type . ')');
        }
        $ackCode = ord($body[1]);
        if ($ackCode !== 0) {
            throw new SigapMqttException('CONNACK ditolak oleh broker (kode ' . $ackCode . ')');
        }
    }

    /** Berlangganan daftar topik. */
    public function subscribe(array $topics, int $qos = 1): void
    {
        $this->assertConnected();
        $packetId = $this->nextPacketId();
        $body     = pack('n', $packetId);
        foreach ($topics as $topic) {
            $body .= $this->encodeString((string) $topic) . chr(max(0, min(1, $qos)));
        }
        // flags 0x02 = SUBSCRIBE
        $this->writePacket(8, $body, 0x02);

        // Tunggu SUBACK (tipe 9); abaikan bila tidak datang dalam 3 detik
        $deadline = microtime(true) + 3.0;
        while (microtime(true) < $deadline) {
            $packet = $this->readPacket(1.0);
            if ($packet === null) {
                continue;
            }
            if ($packet[0] === 9) {
                return;
            }
            if ($packet[0] === 3) {
                // PUBLISH datang lebih dulu — biarkan konsumen memprosesnya
                $this->pending[] = $packet[1];
            }
        }
        throw new SigapMqttException('Broker tidak mengirim SUBACK');
    }

    /** Terbitkan pesan ke topik. */
    public function publish(string $topic, string $payload, int $qos = 0, bool $retain = false): void
    {
        $this->assertConnected();

        $flags = ($qos === 1 ? 0x02 : ($qos === 2 ? 0x04 : 0x00)) | ($retain ? 0x01 : 0x00);
        $body  = $this->encodeString($topic);
        if ($qos > 0) {
            $body .= pack('n', $this->nextPacketId());
        }
        $body .= $payload;

        $this->writePacket(3, $body, $flags);
    }

    /**
     * Baca satu paket berikutnya.
     * @return array{0:int,1:string}|null null bila tidak ada paket dalam $timeout
     */
    public function readPacket(float $timeout = 1.0): ?array
    {
        $this->assertConnected();

        $first = $this->readBytes(1, $timeout);
        if ($first === null) {
            return null;
        }

        // Remaining length (variable byte integer)
        $length = 0;
        $multiplier = 1;
        for ($i = 0; $i < 4; $i++) {
            $byte = $this->readBytes(1, $timeout);
            if ($byte === null) {
                throw new SigapMqttException('Koneksi terputus saat membaca panjang paket');
            }
            $ord   = ord($byte);
            $length += ($ord & 0x7F) * $multiplier;
            if (($ord & 0x80) === 0) {
                break;
            }
            $multiplier *= 128;
        }

        $body = $length > 0 ? $this->readBytes($length, $timeout) : '';
        if ($body === null) {
            throw new SigapMqttException('Koneksi terputus saat membaca isi paket');
        }

        return [ord($first[0]) >> 4, $body];
    }

    /** Kembalikan paket PUBLISH yang tertahan saat subscribe (jika ada). */
    public function drainPending(): array
    {
        $out = $this->pending;
        $this->pending = [];
        return $out;
    }

    /** @var string[] paket PUBLISH yang tertahan */
    private array $pending = [];

    /** Kirim PINGREQ bila sudah waktunya (dipanggil loop pembaca). */
    public function ping(): void
    {
        $this->assertConnected();
        $this->writePacket(12, '');
    }

    public function keepAliveInterval(): int
    {
        return $this->keepAlive;
    }

    /** Tutup koneksi dengan rapi. */
    public function disconnect(): void
    {
        if (is_resource($this->socket)) {
            try {
                $this->writePacket(14, '');
            } catch (Throwable $e) {
                // abaikan gagal kirim DISCONNECT saat penutupan
            }
            fclose($this->socket);
        }
        $this->socket = null;
    }

    public function __destruct()
    {
        $this->disconnect();
    }

    // --------------------------------------------------------------
    // Internal
    // --------------------------------------------------------------

    private function assertConnected(): void
    {
        if (!is_resource($this->socket)) {
            throw new SigapMqttException('Koneksi MQTT belum terbuka');
        }
    }

    private function nextPacketId(): int
    {
        $this->packetId = ($this->packetId % 65535) + 1;
        return $this->packetId;
    }

    private function encodeString(string $value): string
    {
        return pack('n', strlen($value)) . $value;
    }

    private function writePacket(int $type, string $body, int $flags = 0): void
    {
        $this->assertConnected();

        $header = chr((($type & 0x0F) << 4) | ($flags & 0x0F));

        $remaining = strlen($body);
        $varint = '';
        do {
            $digit = $remaining % 128;
            $remaining = intdiv($remaining, 128);
            if ($remaining > 0) {
                $digit |= 0x80;
            }
            $varint .= chr($digit);
        } while ($remaining > 0);

        $written = @fwrite($this->socket, $header . $varint . $body);
        if ($written === false || $written < strlen($header . $varint . $body)) {
            throw new SigapMqttException('Gagal mengirim paket MQTT');
        }
        fflush($this->socket);
    }

    /** @return string|null null bila timeout / tidak ada data */
    private function readBytes(int $count, float $timeout = 1.0): ?string
    {
        $data = '';
        $deadline = microtime(true) + $timeout;

        while (strlen($data) < $count) {
            $remaining = $deadline - microtime(true);
            if ($remaining <= 0) {
                return null;
            }
            $chunk = @fread($this->socket, $count - strlen($data));
            if ($chunk === false || $chunk === '') {
                if (feof($this->socket)) {
                    throw new SigapMqttException('Koneksi ke broker terputus');
                }
                usleep(20000);
                continue;
            }
            $data .= $chunk;
        }

        return $data;
    }
}
