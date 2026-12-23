<?php

namespace App\Llm;

use RuntimeException;

/** The answer broke the schema or a business rule. The message is sent back to the model. */
class InvalidClassification extends RuntimeException {}
