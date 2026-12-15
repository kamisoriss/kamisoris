<?php
declare(strict_types=1);

namespace Bga\Games\kamisoris\States;
use Bga\GameFramework\Components\Counters\OutOfRangeCounterException;
use Bga\GameFramework\Components\Counters\UnknownPlayerException;
use Bga\GameFramework\StateType;
use Bga\GameFramework\SystemException;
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

    /**
     * @throws OutOfRangeCounterException
     * @throws UnknownPlayerException
     * @throws SystemException
     */
    public function onEnteringState() {
        // remove the played cards
        [$playerNo, $points] = $this->game->cardManager->endTrick();

        // Notify
        $this->bga->notify->all("endTrick", clienttranslate('${player_name} captures the trick (${points} in the trick)'), [
            'playerNo' => $playerNo,
            'points' => $points,

        ]);
        if ($points !== 0) {
            $this->bga->playerScore->inc($playerNo, $points); // this will update the JS counter automatically
        }
        if ($this->game->cardManager->getPlayerHand($playerNo)->isEmpty()) {
            return EndRound::class;
        }
        return PlayCard::class;
    }
}