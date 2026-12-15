<?php
declare(strict_types=1);

namespace Bga\Games\kamisoris\States;
use Bga\GameFramework\StateType;
use Bga\Games\kamisoris\Game;

class EndTrick extends \Bga\GameFramework\States\GameState {
    function __construct(
        protected Game $game,
    ) {
        parent::__construct($game,
            id: 20,
            type: StateType::GAME,
        );
    }

    public function onEnteringState() {
        // remove the played cards
        [$playerNo, $points] = $this->game->cardManager->endTrick();

        // Notify
        $this->bga->notify->all("endTrick", clienttranslate('${player_name} captures the trick (${points} in the trick)'), [
            'playerNo' => $playerNo,
            'points' => $points,
        ]);

        return PlayCard::class;
    }
}