<?php
declare(strict_types=1);

namespace Bga\Games\kamisoris\States;

use Bga\GameFramework\StateType;
use Bga\Games\kamisoris\Game;
use Bga\Games\kamisoris\States\EndScore;
use Bga\Games\kamisoris\States\PlayCard;

class EndRound extends \Bga\GameFramework\States\GameState {

    function __construct(
        protected Game $game,
    ) {
        parent::__construct($game,
            id: 30,
            type: StateType::GAME,
        );
    }

    public function onEnteringState() {
        if ($this->bga->playerScore->getMax() >= 100) {
            return EndScore::class;
        }

        $this->game->cardManager->resetDeck();
        $dealtCards = $this->game->cardManager->dealCards();

        // Notify
        $private = [];
        foreach ($dealtCards as $playerNo => $newHand) {
            $private[$playerNo] = [
                'hand' => $newHand->values(),
            ];
        }
        $this->bga->notify->all("dealtCards", clienttranslate('A new round starts'), [
            '_private' => $private
        ]);

        return $this->game->redirectToNewRound();
    }
}