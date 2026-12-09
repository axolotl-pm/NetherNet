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

/**
 * Packet type, sender and protocol version, which every datagram carries right after its length.
 */
final class PacketHeader{

	public const SIZE = 18;

	public function __construct(
		public readonly PacketType $type,
		public readonly int $senderId,
		public readonly int $version
	){}

	/**
	 * @throws DataDecodeException
	 * @throws DiscoveryException
	 */
	public static function read(ByteBufferReader $in) : self{
		$rawType = LE::readUnsignedShort($in);
		$senderId = LE::readUnsignedLong($in);
		$version = LE::readUnsignedLong($in);

		$type = PacketType::tryFrom($rawType) ?? throw new DiscoveryException("Unknown packet type $rawType");

		return new self($type, $senderId, $version);
	}

	public function write(ByteBufferWriter $out) : void{
		LE::writeUnsignedShort($out, $this->type->value);
		LE::writeUnsignedLong($out, $this->senderId);
		LE::writeUnsignedLong($out, $this->version);
	}
}
