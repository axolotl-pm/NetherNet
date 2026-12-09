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

namespace pocketmine\nethernet\signaling\lan;

use PHPUnit\Framework\TestCase;

final class ReliableReceiveWindowTest extends TestCase{

	public function testRepeatIsADuplicate() : void{
		$window = new ReliableReceiveWindow(0.0);

		self::assertSame(ReliableReceiveResult::NEW, $window->receive(5, 0.0));
		self::assertSame(ReliableReceiveResult::DUPLICATE, $window->receive(5, 0.0));
	}

	/** The sender numbers packets for every host it talks to, so sequences arrive with gaps and out of order. */
	public function testSequencesMayArriveWithGapsAndOutOfOrder() : void{
		$window = new ReliableReceiveWindow(0.0);

		self::assertSame(ReliableReceiveResult::NEW, $window->receive(7, 0.0));
		self::assertSame(ReliableReceiveResult::NEW, $window->receive(3, 0.0));
		self::assertSame(ReliableReceiveResult::DUPLICATE, $window->receive(7, 0.0));
		self::assertSame(ReliableReceiveResult::DUPLICATE, $window->receive(3, 0.0));
	}

	public function testOnlyTheNewestSequencesAreTracked() : void{
		$window = new ReliableReceiveWindow(0.0);
		$window->receive(1000, 0.0);

		self::assertSame(ReliableReceiveResult::NEW, $window->receive(1000 - ReliableReceiveWindow::SIZE + 1, 0.0));
		self::assertSame(ReliableReceiveResult::OUT_OF_RANGE, $window->receive(1000 - ReliableReceiveWindow::SIZE, 0.0));
	}

	public function testOutOfRangeSequenceDoesNotKeepTheWindowAlive() : void{
		$window = new ReliableReceiveWindow(1.0);
		$window->receive(1000, 2.0);
		$window->receive(1, 9.0);

		self::assertSame(2.0, $window->getLastActivity());
	}
}
