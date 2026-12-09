<?php

/*
 * This file is part of NetherNet.
 * Copyright (C) 2026 Axolotl Team <https://github.com/axolotl-pm/NetherNet>
 *
 * NetherNet is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\nethernet\signaling\lan\packet;

use pmmp\encoding\ByteBufferReader;
use pmmp\encoding\ByteBufferWriter;
use pmmp\encoding\DataDecodeException;
use pmmp\encoding\LE;
use function strlen;

final class PacketSerializer{

	private const LENGTH_SIZE = 2;

	public const RELIABLE_VERSION = 1;

	private function __construct(){}

	public static function encode(Packet $packet) : string{
		return DiscoveryCipher::seal(self::encodePlaintext($packet, $packet->getType()->isReliable() ? self::RELIABLE_VERSION : 0));
	}

	public static function encodePlaintext(Packet $packet, int $version) : string{
		$body = new ByteBufferWriter();
		(new PacketHeader($packet->getType(), $packet->senderId, $version))->write($body);
		$packet->encodeBody($body);

		$payload = new ByteBufferWriter();
		LE::writeUnsignedShort($payload, strlen($body->getData()) + 2);
		$payload->writeByteArray($body->getData());

		return $payload->getData();
	}

	/**
	 * @throws DiscoveryException
	 */
	public static function decode(string $frame) : Packet{
		$in = new ByteBufferReader(DiscoveryCipher::open($frame));

		try{
			$header = self::readHeader($in);
			if($header->type->isReliable() && $header->version !== self::RELIABLE_VERSION){
				throw new DiscoveryException("Reliable packet has protocol version $header->version");
			}

			$packet = match($header->type){
				PacketType::REQUEST => new RequestPacket($header->senderId),
				PacketType::RESPONSE => ResponsePacket::decodeBody($header->senderId, $in),
				PacketType::MESSAGE => MessagePacket::decodeBody($header->senderId, $in),
				PacketType::RELIABLE => ReliablePacket::decodeBody($header->senderId, $in),
				PacketType::ACKNOWLEDGEMENT => AcknowledgementPacket::decodeBody($header->senderId, $in)
			};

			if($in->getUnreadLength() !== 0){
				throw new DiscoveryException("Datagram has " . $in->getUnreadLength() . " unread bytes remaining");
			}
		}catch(DataDecodeException $e){
			throw new DiscoveryException("Unexpected end of datagram payload: " . $e->getMessage(), 0, $e);
		}

		return $packet;
	}

	/**
	 * @throws DataDecodeException
	 * @throws DiscoveryException
	 */
	public static function readHeader(ByteBufferReader $in) : PacketHeader{
		$available = $in->getUnreadLength();
		if($available < self::LENGTH_SIZE + PacketHeader::SIZE){
			throw new DiscoveryException("Datagram of $available bytes is too short to hold a header");
		}

		//only framing: the datagram already ends where the packet does
		$declaredLength = LE::readUnsignedShort($in);
		$header = PacketHeader::read($in);
		self::assertSupportedVersion($header->version);

		return $header;
	}

	/**
	 * @throws DiscoveryException
	 */
	private static function assertSupportedVersion(int $version) : void{
		//a version of 2^63 or more reads back negative
		if($version < 0 || $version > self::RELIABLE_VERSION){
			throw new DiscoveryException("Unsupported protocol version $version");
		}
	}
}
