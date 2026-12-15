<?php
declare(strict_types=1);

namespace Bga\Games\kamisoris\Cards;

use Bga\GameFramework\Components\ItemManager\ItemManager;
use Bga\GameFramework\Components\ItemManager\ItemLocation;
use Bga\GameFramework\Helpers\Collection;
use Bga\Games\kamisoris\Game;
use Bga\GameFramework\SystemException;

final class CardLocation {
    public const string DECK = 'deck';
    public const string HAND = 'hand';
<<<<<<< Updated upstream
    public const string PLAYED = 'played';
    public const string CAPTURED = 'captured';
    public const string TEMPORARY = 'temporary';
=======
    const string PLAYED = 'played';
>>>>>>> Stashed changes

    private function __construct() {}
}

<<<<<<< Updated upstream

class CardManager
{
=======
class CardManager {
>>>>>>> Stashed changes
    const string TRICK_SUIT = 'TrickSuit';

    /** @var ItemManager<Card> */
    public ItemManager $items;

    private \Bga\GameFramework\Bga $bga;

    function __construct(
        protected Game $game,
    )
    {
        $this->bga = $game->bga;

        $this->items = $this->bga->itemManagerFactory->createItemManager(
            Card::class,
            locations: [
                new ItemLocation(CardLocation::DECK),
                new ItemLocation(CardLocation::HAND),
                new ItemLocation(CardLocation::PLAYED),
<<<<<<< Updated upstream
                new ItemLocation(CardLocation::CAPTURED),
                new ItemLocation(CardLocation::TEMPORARY),
=======
>>>>>>> Stashed changes

            ],
        );
    }

    /**
     * Create the table for the items, based on the item class #[Item].
     */
    public function initDb(): void
    {
        $this->items->initDb();
    }

    /**
     * Creates the 52 cards.
     */
    public function setup()
    {

        $cards = [];
        foreach ([1, 2, 3, 4] as $suit) { // spade, heart, diamond, club
            for ($value = 2; $value <= 14; $value++) { // 2, 3, 4, ... K, A
                $cards[] = ['location' => 'deck', 'suit' => $suit, 'value' => $value];
            }
        }

        $this->items->createItems($cards);
        // shuffle the cards in the deck
        $this->items->shuffle(CardLocation::DECK);
    }

    /**
     * Deal cards to player hands.
     */
    public function dealCards()
    {
        $playerNos = array_values(array_map(fn($player) => (int)$player['player_no'], $this->game->loadPlayersBasicInfos()));
        $cardsPerPlayer = intdiv($this->items->countItemsInLocation(CardLocation::DECK), count($playerNos));
        $this->bga->tableStats->inc('rounds', 1);
        $dealtCards = [];
        foreach ($playerNos as $playerNo) {
            // give this player $cardsPerPlayer (from the shuffled deck to the player hand)
            $dealtCards[$playerNo] = $this->items->pickItems($cardsPerPlayer, [CardLocation::DECK], [CardLocation::HAND, $playerNo]);
        }
        $this->activateRoundFirstPlayer();
        return $dealtCards;
    }

    /**
     * @param int $playerNo
     * @return Collection
     */
    public function getPlayerHand(int $playerNo): Collection
    {
        return $this->items->getItemsInLocation([CardLocation::HAND, $playerNo]);
    }

    /**
     * @return Collection<Card>
     */
    public function getPlayableCards(int $playerNo): Collection
    {
        // Get all data needed to check playable cards at the moment
        $currentTrickSuit = $this->bga->globals->get(self::TRICK_SUIT, null);
        $hand = $this->getPlayerHand($playerNo);

        $playableCards = $hand->filter(fn($card) => $currentTrickSuit === null || $card->suit === $currentTrickSuit);

        if (!$playableCards->isEmpty()) {
            // we can play the required suit
            return $playableCards;
        }
        // we can't, so play any card
        return $hand;

    }
<<<<<<< Updated upstream

    /**
     * @return Collection<Card>
     */
    public function getPlayedCards(): Collection
    {
        return $this->items->getItemsInLocation([CardLocation::PLAYED]);
    }

=======
    /**
     * @return Collection<Card>
     */
    public function getPlayedCards(): Collection {
        return $this->items->getItemsInLocation([CardLocation::PLAYED]);
    }
>>>>>>> Stashed changes
    /**
     * Play a card and update the trick suit if necessary
     *
     * @param int $playerNo
     * @param Card $card
     */
<<<<<<< Updated upstream
    public function playCard(int $playerNo, Card $card): void
    {
=======
    public function playCard(int $playerNo, Card $card): void {
>>>>>>> Stashed changes
        $this->items->moveItem($card, [CardLocation::PLAYED, $playerNo]);

        if ($this->bga->globals->get(self::TRICK_SUIT, null) === null) {
            $this->bga->globals->set(self::TRICK_SUIT, $card->suit);
        }
<<<<<<< Updated upstream
    }

    /**
     * Capture the trick and let its winner lead the next one.
     *
     * @return array{int, int} Winner's player number and penalty points.
     */
    public function endTrick(): array {
        $cards = $this->getPlayedCards();
        $trickSuit = $this->bga->globals->get(self::TRICK_SUIT, null);
        $winnerCard = null;
        $capturedHeartCount = 0;
        $capturedQueenOfSpadesCount = 0;

        foreach ($cards as $card) {
            if ($card->suit === $trickSuit && ($winnerCard === null || $card->value > $winnerCard->value)) {
                $winnerCard = $card;
            }

            if ($card->suit === 2) {
                $capturedHeartCount++;
            } elseif ($card->suit === 1 && $card->value === 12) {
                $capturedQueenOfSpadesCount++;
            }
        }

        if ($winnerCard === null) {
            throw new SystemException('Cannot end a trick without a card of the led suit and its player.');
        }

        $playerNo = $winnerCard->locationArg;
        $this->items->moveItems($cards, [CardLocation::CAPTURED, $playerNo]);
        $this->bga->globals->delete(self::TRICK_SUIT);
        $this->game->gamestate->changeActivePlayer($this->game->getPlayerIdByNo($playerNo));

        $points = $capturedQueenOfSpadesCount * 13 + $capturedHeartCount;
        if ($capturedQueenOfSpadesCount === 0 && $capturedHeartCount === 0) {
            $this->bga->playerStats->inc('getNoPoints', 1, $playerNo);
        } else {
            $this->bga->playerStats->inc('getQueenOfSpades', $capturedQueenOfSpadesCount, $playerNo);
            $this->bga->playerStats->inc('getHeart', $capturedHeartCount, $playerNo);
        }

        return [$playerNo, $points];
    }

    public function resetDeck()
    {
        $this->items->moveAllItemsInLocation(null, "deck");
        $this->items->shuffle('deck');
    }
    /**
     * Make the owner of the 2♣ the first player
     */
    private function activateRoundFirstPlayer(): void {
        $firstPlayerCard = $this->items->getItemsInLocation(CardLocation::HAND)->find(fn($card) => $card->suit === 3 && $card->value === 2);
        $this->game->gamestate->changeActivePlayer($this->game->getPlayerIdByNo($firstPlayerCard->locationArg));
    }
    /**
     * @param Collection<Card> $cards
     */
    public function moveCardsToTemporary(Collection $cards, int $forPlayerNo): void {
        $this->items->moveItems($cards, [CardLocation::TEMPORARY, $forPlayerNo]);
    }
    public function passTemporaryCards(): array
    {
        $playerNos = array_values(array_map(fn($player) => (int)$player['player_no'], $this->game->loadPlayersBasicInfos()));

        $passedCards = [];
        foreach ($playerNos as $playerNo) {
            $temporaryCards = $this->items->getItemsInLocation([CardLocation::TEMPORARY, $playerNo]);
            $this->items->moveItems($temporaryCards, [CardLocation::HAND, $playerNo]);
            $passedCards[$playerNo] = $temporaryCards;
        }

        $this->activateRoundFirstPlayer();
        return $passedCards;
=======
>>>>>>> Stashed changes
    }
}