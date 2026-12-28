<?php

declare(strict_types=1);

use Pair\Data\ArraySerializableData;
use Pair\Data\ReadModel;

/** Details for the administrator's first page after installation. */
final readonly class UserWelcomePageState implements ReadModel {

	use ArraySerializableData;

	/** Capture the actual project and framework selected by Composer. */
	public function __construct(
		public string $name,
		public string $application,
		public string $version,
		public bool $development
	) {}

	/** Export the same values used by the layout. */
	public function toArray(): array {

		return get_object_vars($this);

	}

}
