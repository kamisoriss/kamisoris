/**
 * @typedef {Object} Card
 * @property {number} id
 * @property {number} locationArg
 * @property {number} suit
 * @property {number} value
 */

/**
 * @typedef {Player & {
 *   id: number,
 *   no: number,
 *   energy: number
 * }} kamisorisPlayer
 */

/**
 * @typedef {Gamedatas<kamisorisPlayer> & {
 *   hand: Card[],
 *   playedCards: Card[]
 * }} kamisorisGamedatas
 */

/**
 * @typedef {Object} PlayCardArgs
 * @property {Card[]} playableCards
 */

/** @type {typeof globalThis.BgaAnimations} */
const BgaAnimations = await globalThis.importEsmLib('bga-animations', '1.x');
/** @type {typeof globalThis.BgaCards} */
const BgaCards = await globalThis.importEsmLib('bga-cards', '1.x');

class CardManager extends BgaCards.Manager {
    constructor(game) {
        super({
            animationManager: game.animationManager,
            type: 'hearts-card',
            setupFrontDiv: (card, div) => {
                // (nx, ny) : indices in sprite
                var nx = card.value - 2;
                var ny = card.suit - 1;
                div.style.backgroundPosition = `${nx * 100 / 12}% ${ny * 100 / 3}%`;
            },
            cardWidth: 84,
            cardHeight: 117,
            cardBorderRadius: '4px',
            isCardVisible: (card) => !!card.suit,
        });
    }
}

class PlayCard {
    /** @type {PlayCardArgs} */
    args;

    constructor(game, bga) {
        this.game = game;
        this.bga = bga;
    }

    /**
     * @param {PlayCardArgs} args
     * @param {boolean} isCurrentPlayerActive
     */
    onEnteringState(args, isCurrentPlayerActive) {
        this.bga.statusBar.setTitle(isCurrentPlayerActive ?
            _('${you} must play a card') :
            _('${actplayer} must play a card')
        );
        if (isCurrentPlayerActive && this.game.playerHand) {
            this.game.playerHand.setSelectionMode('single', args.playableCards);
        }
    }

    /**
     * @param {PlayCardArgs} args
     * @param {boolean} isCurrentPlayerActive
     */
    onLeavingState(args, isCurrentPlayerActive) {
        if (isCurrentPlayerActive && this.game.playerHand) {
            this.game.playerHand.setSelectionMode('none');
        }
    }

    onPlayerActivationChange(args, isCurrentPlayerActive) {}

    /**
     * @param {Card} card
     */
    onPlayCard(card) {
        if (!this.args.playableCards.find(c => c.id === card.id)) {
            return;
        }
        this.bga.actions.performAction("actPlayCard", { id: card.id });
    }
}

class GiveCards {
    constructor(game, bga) {
        this.game = game;
        this.bga = bga;
    }

    onEnteringState(args, isCurrentPlayerActive) {
        this.onPlayerActivationChange(args, isCurrentPlayerActive);
    }

    onLeavingState(args, isCurrentPlayerActive) {
        if (this.game.playerHand) {
            this.game.playerHand.setSelectionMode('none');
        }
    }

    onPlayerActivationChange(args, isCurrentPlayerActive) {
        this.bga.statusBar.setTitle(isCurrentPlayerActive ?
            _('${you} must choose 3 cards to give to the player on your left') :
            _('All players must choose 3 cards to give to the player on their left')
        );

        if (this.game.playerHand) {
            this.game.playerHand.setSelectionMode(isCurrentPlayerActive ? 'multiple' : 'none');
            if (isCurrentPlayerActive) {
                this.button = this.bga.statusBar.addActionButton(
                    _('Give the 3 selected cards'),
                    () => this.bga.actions.performAction('actGiveCards', {
                        ids: this.game.playerHand.getSelection().map(card => card.id)
                    }),
                    { disabled: this.game.playerHand.getSelection().length !== 3 }
                );
            }
        }
    }

    /**
     * @param {Card[]} selectedCards
     */
    onCardSelectionChange(selectedCards) {
        if (this.button) {
            this.button.disabled = selectedCards.length !== 3;
        }
    }
}

export class Game {
    playedCards = [];

    /** @type {CardManager} */
    cardManager;

    /**
     * @param {Bga} bga
     */
    constructor(bga) {
        console.log('kamisoris constructor');
        this.bga = bga;

        // Declare the State classes
        this.PlayCard = new PlayCard(this, bga);
        this.bga.states.register('PlayCard', this.PlayCard);

        this.GiveCards = new GiveCards(this, bga);
        this.bga.states.register('GiveCards', this.GiveCards);

        this.bga.states.logger = console.log;
    }

    /**
     * @param {kamisorisGamedatas} gamedatas
     */
    setup(gamedatas) {
        this.animationManager = new BgaAnimations.Manager({
            animationsActive: () => this.bga.gameui.bgaAnimationsActive(),
        });
        this.cardManager = new CardManager(this);
        console.log("Starting game setup", gamedatas);
        this.gamedatas = gamedatas;

        this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', `
            <div id="player-tables"></div>
        `);

        this.playedCards = [];
        this.voids = [];

        // Setting up player zones
        Object.values(gamedatas.players).forEach(player => {
            const playerNo = this.bga.players.getPlayerNoById(Number(player.id));
            document.getElementById('player-tables').insertAdjacentHTML('beforeend', `
                <div id="player-${playerNo}-zone" class="player-table whiteblock">
                    <strong>${this.bga.players.getFormattedPlayerName(Number(player.id))}</strong>
                    <div id="player-${playerNo}-played-card" class="played-card"></div>
                </div>
            `);
            this.voids[playerNo] = new BgaCards.VoidStock(this.cardManager, document.querySelector(`#player-${playerNo}-zone strong`));
            this.playedCards[playerNo] = new BgaCards.LineStock(this.cardManager, document.getElementById(`player-${playerNo}-played-card`));
            this.playedCards[playerNo].addCards(gamedatas.playedCards.filter(card => card.locationArg === playerNo));
        });

        // Display the player hand
        if (!this.bga.players.isCurrentPlayerSpectator()) {
            document.getElementById('player-tables').insertAdjacentHTML('afterend', `
                <div class="player-hand whiteblock">
                    <strong>${_('Your hand')}</strong>
                    <div id="myhand"></div>
                </div>
            `);
            this.playerHand = new BgaCards.HandStock(this.cardManager, document.getElementById('myhand'));
            this.playerHand.addCards(gamedatas.hand);
            this.playerHand.onCardClick = card => this.bga.states.getCurrentMainStateClass().onPlayCard?.(card);
            this.playerHand.onSelectionChange = selectedCards => this.bga.states.getCurrentMainStateClass().onCardSelectionChange?.(selectedCards);
        }

        this.setupNotifications();
        console.log("Ending game setup");
    }

    setupNotifications() {
        console.log('notifications subscriptions setup');
        this.bga.notifications.setupPromiseNotifications({
            logger: console.log
        });
    }

    async notif_playedCard(args) {
        await this.playedCards[args.playerNo].addCard(args.card);
    }

    async notif_endTrick(args) {
        const winnerZone = document.getElementById(`player-${args.playerNo}-zone`);
        winnerZone.classList.add('trick-winner');
        await this.bga.gameui.wait(1000);

        const trickCards = [];
        this.playedCards.forEach(playedCardStock => trickCards.push(...playedCardStock.getCards()));
        await this.voids[args.playerNo].addCards(trickCards, { fromPlaceholder: 'off', toPlaceholder: 'off' });
        winnerZone.classList.remove('trick-winner');
    }

    async notif_dealtCards(args) {
        if (args.hand && this.playerHand) {
            await this.playerHand.addCards(args.hand);
        }
    }

    async notif_giveCards(args) {
        if (this.playerHand) {
            await this.playerHand.removeCards(args.cards);
        }
    }
}
