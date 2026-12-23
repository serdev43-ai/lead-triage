<?php

namespace App\Llm;

use RuntimeException;

/** The lead cannot be classified automatically and has to be reviewed by a person. */
class ClassificationFailed extends RuntimeException {}
