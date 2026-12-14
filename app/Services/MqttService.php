<?php

namespace App\Services;

use PhpMqtt\Client\MqttClient;
use PhpMqtt\Client\ConnectionSettings;
use RuntimeException;

class MqttService
{
    private ?MqttClient $client = null;

    public function connect(): MqttClient
    {
        $this->disconnect();

        $username = config('mqtt.username');
        $password = config('mqtt.password');
        $caFile = config('mqtt.tls.ca_file');

        if (empty($username) || empty($password)) {
            throw new RuntimeException(
                'MQTT credentials are not configured.'
            );
        }

        if (
            !config('mqtt.tls.enabled') ||
            !config('mqtt.tls.verify_peer') ||
            !config('mqtt.tls.verify_peer_name') ||
            config('mqtt.tls.allow_self_signed')
        ) {
            throw new RuntimeException(
                'Insecure MQTT TLS configuration.'
            );
        }

        if (!is_readable($caFile)) {
            throw new RuntimeException(
                'MQTT CA certificate is not readable.'
            );
        }

        $settings = (new ConnectionSettings())
            ->setUsername($username)
            ->setPassword($password)
            ->setKeepAliveInterval(
                config('mqtt.connection.keep_alive')
            )
            ->setConnectTimeout(
                config('mqtt.connection.connect_timeout')
            )
            ->setUseTls(true)
            ->setTlsVerifyPeer(true)
            ->setTlsVerifyPeerName(true)
            ->setTlsSelfSignedAllowed(false)
            ->setTlsCertificateAuthorityFile($caFile);

        $this->client = new MqttClient(
            config('mqtt.host'),
            config('mqtt.port'),
            config('mqtt.client_id'),
            MqttClient::MQTT_3_1_1
        );

        $this->client->connect($settings, true);

        return $this->client;
    }

    public function subscribe(
        string $topic,
        callable $callback
    ): void {
        $this->getClient()->subscribe(
            $topic,
            $callback,
            config('mqtt.connection.qos', 1)
        );
    }

    public function publish(
        string $topic,
        array $data,
        int $qos = 1
    ): void {
        $payload = json_encode(
            $data,
            JSON_THROW_ON_ERROR
        );

        $this->getClient()->publish(
            $topic,
            $payload,
            $qos,
            false
        );
    }

    public function listen(): void
    {
        $this->getClient()->loop(true);
    }

    public function interrupt(): void
    {
        if (
            $this->client !== null &&
            $this->client->isConnected()
        ) {
            $this->client->interrupt();
        }
    }

    public function disconnect(): void
    {
        $client = $this->client;

        $this->client = null;

        if (
            $client !== null &&
            $client->isConnected()
        ) {
            $client->disconnect();
        }
    }

    private function getClient(): MqttClient
    {
        if (
            $this->client === null ||
            !$this->client->isConnected()
        ) {
            throw new RuntimeException(
                'MQTT client is not connected.'
            );
        }

        return $this->client;
    }
}
