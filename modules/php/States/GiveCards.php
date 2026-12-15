<?php
declare(strict_types=1);

namespace Bga\Games\kamisoris\States;

use Bga\GameFramework\Actions\Types\IntArrayParam;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\UserException;
use Bga\Games\kamisoris\Game;

class GiveCards extends GameState {
    function __construct(
        protected Game $game,
    ) {
        parent::__construct($game,
            id: 5,
            type: StateType::MULTIPLE_ACTIVE_PLAYER,
        );
    }

    public function onEnteringState() {
        $this->game->gamestate->setAllPlayersMultiactive();
    }
    #[PossibleAction]
    function actGiveCards(#[IntArrayParam] array $ids, int $currentPlayerNo) {
        $cards = $this->game->cardManager->getPlayerHand($currentPlayerNo)->filter(fn($card) => in_array($card->id, $ids));
        if (count($cards) != 3) {
            throw new UserException("Some of these cards don't exist or are not in your hand");
        }

        $nextPlayerId = $this->game->getPlayerAfter($this->game->getPlayerIdByNo($currentPlayerNo));
        $nextPlayer = (int)$this->game->getPlayerNoById($nextPlayerId);

        $this->game->cardManager->moveCardsToTemporary($cards, $nextPlayer);

        // Notify the player so we can make these cards disappear
        $this->bga->notify->player($currentPlayerNo, "giveCards", clienttranslate('You passed 3 cards to ${player_name}'), [
            'player_name' => $this->game->getPlayerNameByNo($nextPlayer),
            'cards' => $cards->values(),
            'toPlayer' => $nextPlayer,
        ]);

        // Make this player inactive now
        $this->game->gamestate->setPlayerNonMultiactive(
            $this->game->getPlayerIdByNo($currentPlayerNo),
            [$this, 'takeCards']
        );
    }
    function takeCards() {
        $passedCards = $this->game->cardManager->passTemporaryCards();

        // Notify
        $private = [];
        foreach ($passedCards as $playerNo => $newHand) {
            $private[$playerNo] = [
                'hand' => $newHand->values(),
            ];
        }
        $this->bga->notify->all("dealtCards", clienttranslate('Passed cards are distributed'), [
            '_private' => $private
        ]);

        return PlayCard::class;
    }
    function zombie(int $playerNo) {
        $cards = $this->game->cardManager->getPlayerHand($playerNo);
        $ids = $cards->pluck('id')->values();
        shuffle($ids);
        $zombieChoice = array_slice($ids, 0, 3);
        $this->actGiveCards($zombieChoice, $playerNo);
    }
}