<?php

namespace App\Album\Content;

use DomainException;

/** A move the game rules don't allow; its message is safe to show to the player. */
final class BoardRuleException extends DomainException {}
