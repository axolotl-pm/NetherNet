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

enum ReliableReceiveResult{
	/**
	 * The sequence had not been received before.
	 */
	case NEW;
	/**
	 * The sequence was already received, but the sender may not know that yet.
	 */
	case DUPLICATE;
	/**
	 * The sequence is too far behind the newest one to be tracked.
	 */
	case OUT_OF_RANGE;
}
