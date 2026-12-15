<?php

declare(strict_types=1);

namespace Bga\Games\kamisoris\States;

use Bga\GameFramework\GameResult\GameResult;
use Bga\GameFramework\StateType;
use Bga\Games\kamisoris\Game;

const ST_END_GAME = 99;

class EndScore extends \Bga\GameFramework\States\GameState
{

    function __construct(
        protected Game $game,
    ) {
        parent::__construct($game,
            id: 98,
            type: StateType::GAME,
        );
    }

    /**
     * Game state action, example content.
     *
     * The onEnteringState method of state `EndScore` is called just before the end of the game.
     */
    public function onEnteringState(): GameResult
    {
        // Here, we would compute scores if they are not updated live, and compute average statistics

        return GameResult::individualRanking(reverseScore: true);    }
}