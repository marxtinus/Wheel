<template>
    <body :style="{ backgroundImage: backgroundImage ? `url('${backgroundImage}')` : '', backgroundColor: '#2563eb', backgroundRepeat: 'no-repeat', backgroundSize: 'cover', width: 'auto', height: 'auto', justifyContent: 'center', display: 'flex' }">
    <div class="menu-icon" @click="showMenu = !showMenu">
      <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" id="menu-alt" class="icon glyph" fill="#000000" width="36" height="36"><g id="SVGRepo_bgCarrier" stroke-width="0"></g><g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g><g id="SVGRepo_iconCarrier"><path d="M21,19H3a1,1,0,0,1,0-2H21a1,1,0,0,1,0,2Z" style="fill:#231f20"></path><path d="M21,13H3a1,1,0,0,1,0-2H21a1,1,0,0,1,0,2Z" style="fill:#231f20"></path><path d="M21,7H3A1,1,0,0,1,3,5H21a1,1,0,0,1,0,2Z" style="fill:#231f20"></path></g></svg>
      <div v-if="showMenu" class="dropdown-menu">
          <div class="menu-thumb" @click="openParticipantsModal"><img src="/images/participants.png" alt="Miniature 1"></div>
          <div class="menu-thumb" @click="changeBackground('/images/winter.gif')"><img src="/images/winter.gif" alt="Miniature 1"></div>
          <div class="menu-thumb" @click="changeBackground('/images/cherry.gif')"><img src="/images/cherry.gif" alt="Miniature 2"></div>
          <div class="menu-thumb" @click="changeBackground('/images/beach.gif')"><img src="/images/beach.gif" alt="Miniature 3"></div>
          <div class="menu-thumb" @click="changeBackground('/images/christmas.gif')"><img src="/images/christmas.gif" alt="Miniature 3"></div>
          <div class="menu-thumb" @click="changeBackground('/images/autumn.gif')"><img src="/images/autumn.gif" alt="Miniature 3"></div>
      </div>

      <div v-if="showParticipantsModal" class="participants-modal">
        <div class="modal-content">
          <h2>Créer une liste personnalisée de participants</h2>
          <textarea v-model="participantsInput" placeholder="Nom1;Nom2;Nom3" rows="5" style="width:100%"></textarea>
          <div class="modal-actions">
            <button @click="applyParticipants">Valider</button>
            <button @click="closeParticipantsModal">Annuler</button>
          </div>
        </div>
      </div>
    </div>
    <div class="toile">
    <img class="rogers" src="/images/tombola2.png" alt="">

    <div class="vue-winwheel">
        <div class="mobile-container">
<h1 class="text-2xl font-bold">Tirage, Bonne chance a tous!</h1>
            <div class="wheel-wrapper ">
                <div class="canvas-wrapper">
                    <canvas id="canvas" width="810" height="810">
                        <p style="{color: white}" align="center">Sorry, your browser doesn't support canvas. Please try Google Chrome.</p>
                    </canvas>
                </div>
                <div class="button-wrapper">
                    <a class="btn btn-play" href="#" @click.prevent="startSpin()" v-if="!loadingPrize && !wheelSpinning">Jouer!</a>
                    <a class="btn" href="#" @click="remWinner()">retirer</a>

                </div>

            </div>
        </div>
        <div>
            <br><br><br><br><br><br><br><br><br><br><br>
        </div>

    </div>
    </div>
    </body>
</template>


<script>
import * as Winwheel from 'vue-winwheel/Winwheel'
import { Fireworks } from 'fireworks-js'
import Swal from 'sweetalert2'
import { Inertia } from '@inertiajs/inertia'
import {Axios} from "axios";

export default {
    name: 'VueWinWheel',
    props:{
        propsSegments:{}
    },
    data () {
        return {
            audio2 : new Audio('/sound/tick.mp3'),
            audio3: new Audio('/sound/fireworks.mp3'),
            loadingPrize: false,
            theWheel: null,
            modalPrize: false,
            wheelPower: 1,
            wheelSpinning: false,
            prizeName: '',
            winnerID: '',
            showMenu: false,
            backgroundImage: '/images/beach.gif',
            segments: [], // <-- variable réactive locale
            WinWheelOptions: {
                textAlignment  : 'outer',
                textFontSize: 14,
                outterRadius: 810,
                innerRadius: 25,
                lineWidth: 8,
                animation: {
                    type: 'spinOngoing',
                    duration: 0.5
                }
            },
            showParticipantsModal: false,
            participantsInput: ''
        }
    },
    methods: {
        showPrize () {
            const container = document.querySelector('.toile')
            // const fireworks = new Fireworks(container, { /* options */ })
            // this.audio3.play()
            this.modalPrize = true
            Swal.fire({
                title: 'Nous avons un gagnant!',
                text: this.prizeName,
                confirmButtonText: 'Féliçitation!',
            })

        },

        hidePrize () {
            this.modalPrize = false
        },
        remWinner(){
            console.log('déclenchement remWinner');
            // Retire le gagnant du tableau
            this.segments = this.segments.filter(s => s.id !== this.winnerID);
            // Réinitialise winnerID pour éviter un double retrait
            const oldWinner = this.winnerID;
            this.winnerID = null;
            this.$nextTick(() => {
                console.log('[remWinner] segments après retrait:', this.segments.map(s => s.text), 'winnerID retiré:', oldWinner);
                this.resetWheel();
                this.wheelSpinning = false;
            });
        },
        startSpin () {
            if (this.wheelSpinning === false) {
                this.theWheel.startAnimation()
                this.wheelSpinning = true
                this.theWheel = new Winwheel.Winwheel({
                    ...this.WinWheelOptions,
                    numSegments: this.segments.length,
                    segments: this.segments,
                    animation: {
                        type: 'spinToStop',
                        duration: 15,
                        spins: 30,
                        callbackSound: this.playSound,   // Called when the tick sound is to be played.
                        soundTrigger: 'pin',        // Specify pins are to trigger the sound.
                        callbackFinished: this.onFinishSpin
                    },
                    pins :                // Turn pins on.
                        {
                            number     : 40,
                            fillStyle  : 'silver',
                            outerRadius: 2,
                        }
                })

                // example input prize number get from Backend
                // Important thing is to set the stopAngle of the animation before stating the spin.

                var prizeNumber = Math.floor(Math.random() * this.segments.length) // or just get from Backend
                var stopAt = 360 / this.segments.length * prizeNumber - 360 / this.segments.length / 2 // center pin
                // var stopAt = 360 / this.segments.length * prizeNumber - Math.floor(Math.random() * 60) //random location
                this.theWheel.animation.stopAngle = stopAt
                this.theWheel.startAnimation()
                this.wheelSpinning = false
            }
        },
        clearCanvas() {
            const canvas = document.getElementById('canvas');
            if (canvas && canvas.getContext) {
                const ctx = canvas.getContext('2d');
                ctx.clearRect(0, 0, canvas.width, canvas.height);
            }
        },
        resetWheel () {
            console.log('[resetWheel] Début - segments:', this.segments.map(s => s.text));
            // Arrêt et destruction complète de l'ancienne instance
            if (this.theWheel) {
                if (typeof this.theWheel.stopAnimation === 'function' && this.theWheel.tween) {
                    this.theWheel.stopAnimation(false);
                }
                // Suppression de toutes les propriétés de l'ancienne instance
                for (const prop in this.theWheel) {
                    if (Object.prototype.hasOwnProperty.call(this.theWheel, prop)) {
                        delete this.theWheel[prop];
                    }
                }
                this.theWheel = null;
                console.log('[resetWheel] Ancienne instance Winwheel détruite');
            }
            // Efface le canvas même si la roue est vide
            const canvas = document.getElementById('canvas');
            if (canvas && canvas.getContext) {
                const ctx = canvas.getContext('2d');
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                console.log('[resetWheel] Canvas effacé');
            } else {
                console.warn('[resetWheel] Canvas introuvable');
            }
            // Création de la nouvelle roue
            this.theWheel = new Winwheel.Winwheel({
                ...this.WinWheelOptions,
                numSegments: this.segments.length,
                segments: this.segments
            });
            // Redessine la roue
            this.theWheel.rotationAngle = 0;
            this.theWheel.draw();
            this.wheelSpinning = false;
            console.log('[resetWheel] Nouvelle roue créée avec', this.segments.length, 'segments');
        },
        initSpin () {
            this.loadingPrize = true
            this.resetWheel()
            this.loadingPrize = false
        },
        onFinishSpin (indicatedSegment) {
            this.prizeName = indicatedSegment.text
            this.winnerID = indicatedSegment.id
            this.showPrize()
        },
        playSound(){
            this.audio2.play();
        },
        changeBackground(imageUrl) {
          this.backgroundImage = imageUrl;
          this.showMenu = false;
        },
        openParticipantsModal() {
          this.showParticipantsModal = true;
          this.showMenu = false;
        },
        closeParticipantsModal() {
          this.showParticipantsModal = false;
        },
        applyParticipants() {
          const names = this.participantsInput.split(';').map(name => name.trim()).filter(name => name !== '');
          this.segments = names.map((name, index) => ({
            id: `participant-${index + 1}`,
            text: name,
            fillStyle: index % 2 === 0 ? '#c8c4c4' : '#000',
            textFillStyle: index % 2 === 0 ? '#000' : '#fff'
          }));
          this.closeParticipantsModal();
          this.$nextTick(() => {
            this.initSpin();
          });
        }
    },
    computed: {},
    updated () {},
    mounted() {
        this.segments = Array.isArray(this.propsSegments) ? [...this.propsSegments] : [];
        this.initSpin();
    },
    created () {}
}

</script>

<style scoped>
.vue-winwheel {
    text-align: center;
    background-image: url('/static/img/obstacle-run/bg-spinner-mobile.svg');
    background-size: cover;
    background-position: center bottom;
    background-repeat: no-repeat;
}
.vue-winwheel h1 {
    color: #d90e14;
    font-family: 'Avenir', Helvetica, Arial, sans-serif;
    font-size: 42px;
    line-height: 90px;
    letter-spacing: 4px;
    font-weight: 700;
    margin: 0;
}
.vue-winwheel h2 {
    margin: 0;
}
.vue-winwheel #modalSpinwheel.custom-modal .content-wrapper .content {
    width: calc(100vw - 30px);
    padding-top: 52px;
}
.vue-winwheel #modalSpinwheel.custom-modal .content-wrapper .content h2 {
    text-transform: uppercase;
    color: #d90e14;
    margin-bottom: 16px;
    margin-top: 0;
    font-family: 'Avenir', Helvetica, Arial, sans-serif;
    font-size: 18px;
    letter-spacing: 1.1px;
    margin: 0;
}
.vue-winwheel #modalSpinwheel.custom-modal .content-wrapper .content p {
    font-family: 'Avenir', Helvetica, Arial, sans-serif;
    font-size: 14px;
    color: black;
    text-align: center;
    line-height: 25px;
}
.vue-winwheel #modalSpinwheel.custom-modal .content-wrapper .content p strong {
    font-family: 'Avenir', Helvetica, Arial, sans-serif;
}
.vue-winwheel #modalSpinwheel.custom-modal .content-wrapper .content .modal-dismiss {
    top: 12px;
    right: 12px;
}
.vue-winwheel #modalSpinwheel.custom-modal .content-wrapper .content .modal-dismiss i.icon_close {
    font-size: 30px;
    color: #d90e14;
}
.vue-winwheel canvas#canvas {
    position: relative;
}
.vue-winwheel .canvas-wrapper {
    position: relative;
    justify-content: center;

}
.vue-winwheel .canvas-wrapper:after {
    content: '';
    display: block;
    width: 42px;
    background: #d90e14;
    height: 42px;
    position: absolute;
    left: calc(50% - 25px);
    margin: auto;
    border-radius: 100%;
    top: calc(50% - 29px);
    border: 5px solid white;
    box-sizing: content-box;
}
.vue-winwheel .canvas-wrapper:before {
    content: '';
    display: block;
    width: 310px;
    background: #0f0f0f;
    height: 310px;
    position: absolute;
    left: 0;
    right: 0;
    margin: 0 auto;
    border-radius: 100%;
    top: 0;
}
.vue-winwheel .wheel-wrapper {
    position: relative;
}
.vue-winwheel .wheel-wrapper:before {
    content: '';
    width: 62px;
    height: 47px;
    position: absolute;
    top: -10px;
    left: calc(50% - 31px);
    right: 0;
    display: block;
    z-index: 99999;
    background-image: url('/images/cliquet.svg');
    background-repeat: no-repeat;
    background-size: contain;
    background-position: center;
}
.vue-winwheel .wheel-wrapper .button-wrapper {
    margin: 0 auto;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    width: 231px;
    height: 118px;
}
.vue-winwheel .wheel-wrapper .btn.btn-play {
    display: flex;
    padding: 0 58px !important;
    background: #d90e14;
    height: 40px;
    line-height: 40px;
    color: white;
    font-weight: bold;
    text-decoration: none;
    border-radius: 2px;
    font-family: 'Avenir', Helvetica, Arial, sans-serif;
    letter-spacing: 2px;
}

body{
    /* supprimé background-image ici, tout est géré par Vue */
    display:flex;
    background-color: #2563eb;
    /* background-image: url('/images/beach.gif'); */
    background-repeat: no-repeat;
    background-size: cover;
    width: auto;
    height: auto;
    justify-content: center;
}
.rogers{
    padding-bottom: 10%;
    display: flex;
    width: 40%;
    height: auto;
    display: block;
    justify-content: center;
}

.toile{
    display: flex;
    width: 100%;
    height: 100%;


}

.menu-icon {
    position: absolute;
    top: 20px;
    right: 20px;
    cursor: pointer;
    z-index: 1000;
}
.menu-icon svg {
    fill: #d90e14;
    transition: transform 0.3s;
}
.menu-icon:hover svg {
    transform: scale(1.1);
}
.dropdown-menu {
    position: absolute;
    top: 100%;
    right: 0;
    background: white;
    border: 1px solid #d90e14;
    border-radius: 4px;
    overflow: hidden;
    z-index: 1000;
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 4px 0;
}
.menu-thumb {
    width: 110px;
    height: 60px;
    overflow: hidden;
    margin: 0;
    padding: 0;
    display: flex;
    align-items: center;
    justify-content: center;
}
.menu-thumb img {
    width: 100%;
    height: auto;
    display: block;
}
.participants-modal {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.8);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1001;
}

.modal-content {
  background: white;
  padding: 20px;
  border-radius: 8px;
  max-width: 500px;
  width: 100%;
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
}

.modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 10px;
}
</style>
