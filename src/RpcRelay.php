<?php

declare(strict_types=1);

namespace yii2\extensions\roadrunner;

use Spiral\Goridge\Exception\{RelayException, TransportException};
use Spiral\Goridge\{Frame, Relay, StreamRelay};

use function fwrite;
use function ord;
use function rewind;
use function strlen;
use function unpack;

/**
 * Carries RPC calls to RoadRunner and gives up after {@see TIMEOUT}, unlike the relays of Goridge, which wait forever.
 *
 * @internal Connection of {@see Runtime}; use the Goridge relays in an application.
 */
final class RpcRelay extends Relay
{
    /**
     * Size, in bytes, of the header that precedes the options and the payload of a frame.
     */
    private const int HEADER_SIZE = 12;
    /**
     * Longest wait, in seconds, for the connection and for each part of an answer.
     */
    private const int TIMEOUT = 1;

    /**
     * @var resource Connection to the RPC server.
     */
    private $stream;

    /**
     * Connects to the RPC server.
     *
     * @param string $address Address as RoadRunner exports it in `RR_RPC`, with the `tcp://` or `unix://` scheme.
     *
     * @throws RelayException when the server does not accept the connection in time.
     */
    public function __construct(string $address)
    {
        // a refused connection also raises a warning, which Yii would turn into another exception.
        $stream = @stream_socket_client($address, $code, $message, self::TIMEOUT);

        if ($stream === false) {
            throw new RelayException(
                "Connection failed: {$message}.",
            );
        }

        stream_set_timeout($stream, self::TIMEOUT);

        $this->stream = $stream;
    }

    /**
     * Sends a frame.
     *
     * @param Frame $frame Frame to send.
     *
     * @throws TransportException when the server closed the connection.
     */
    public function send(Frame $frame): void
    {
        new StreamRelay($this->stream, $this->stream)->send($frame);
    }

    /**
     * Reads the next frame.
     *
     * Goridge parses the frame from memory, once it is complete: its relays retry a read without end when the server
     * stops in the middle of one.
     *
     * @throws TransportException when the server closes the connection or stops sending.
     *
     * @return Frame Received frame.
     */
    public function waitFrame(): Frame
    {
        $header = $this->read(self::HEADER_SIZE);

        // the low half of the first byte counts the 32-bit words of the header and the options together.
        $optionsSize = (ord($header[0]) & 0x0F) * 4 - self::HEADER_SIZE;

        /**
         * @var array{1: int} $payloadSize
         */
        $payloadSize = unpack('V', $header, 2);

        // not imported: the tests replace `fopen()` of this namespace to make it fail.
        $frame = fopen('php://memory', 'w+b');

        if ($frame === false) {
            throw new TransportException(
                'No memory for the answer.',
            );
        }

        fwrite($frame, $header . $this->read($optionsSize + $payloadSize[1]));
        rewind($frame);

        return new StreamRelay($frame, $frame)->waitFrame();
    }

    /**
     * Reads an exact number of bytes.
     *
     * @param int $length Number of bytes.
     *
     * @throws TransportException when fewer bytes arrive.
     *
     * @return string Bytes read.
     */
    private function read(int $length): string
    {
        $bytes = (string) stream_get_contents($this->stream, $length);

        if (strlen($bytes) !== $length) {
            throw new TransportException(
                'No complete answer.',
            );
        }

        return $bytes;
    }
}
