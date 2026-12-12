/**
 * This file is part of Moodle - http://moodle.org/
 *
 * Moodle is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Moodle is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Moodle.  If not, see <http://www.gnu.org/licenses/>.
 */

/**
 * Throws confetti when a student gets an imageselect question right.
 *
 * The presets come from local_confetti by Odei Alba. Nothing is thrown for
 * users who ask for reduced motion, and only one burst is thrown per page
 * even when several questions on it are right.
 *
 * @module     qtype_imageselect/confetti
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import confetti from 'qtype_imageselect/confetti/confetti';

let thrown = false;

/**
 * A random number between min and max.
 *
 * @param {Number} min
 * @param {Number} max
 * @returns {Number}
 */
const randomInRange = (min, max) => Math.random() * (max - min) + min;

/**
 * Fire part of a 200 particle burst from near the bottom of the screen.
 *
 * @param {Number} particleRatio the share of the 200 particles.
 * @param {Object} options canvas-confetti options.
 */
const fire = (particleRatio, options) => {
    confetti({
        origin: {y: 0.7},
        ...options,
        particleCount: Math.floor(200 * particleRatio),
    });
};

const realisticConfetti = () => {
    fire(0.25, {spread: 26, startVelocity: 55});
    fire(0.2, {spread: 60});
    fire(0.35, {spread: 100, decay: 0.91, scalar: 0.8});
    fire(0.1, {spread: 120, startVelocity: 25, decay: 0.92, scalar: 1.2});
    fire(0.1, {spread: 120, startVelocity: 45});
};

const fireworksConfetti = () => {
    const duration = 15 * 1000;
    const animationEnd = Date.now() + duration;
    const defaults = {startVelocity: 30, spread: 360, ticks: 60, zIndex: 0};

    const interval = setInterval(() => {
        const timeLeft = animationEnd - Date.now();
        if (timeLeft <= 0) {
            clearInterval(interval);
            return;
        }
        const particleCount = 50 * (timeLeft / duration);
        // Particles fall down, so start a bit higher than random.
        confetti({...defaults, particleCount, origin: {x: randomInRange(0.1, 0.3), y: Math.random() - 0.2}});
        confetti({...defaults, particleCount, origin: {x: randomInRange(0.7, 0.9), y: Math.random() - 0.2}});
    }, 250);
};

const snowConfetti = () => {
    const duration = 2 * 1000;
    const animationEnd = Date.now() + duration;
    let skew = 1;

    const frame = () => {
        const timeLeft = animationEnd - Date.now();
        const ticks = Math.max(200, 500 * (timeLeft / duration));
        skew = Math.max(0.8, skew - 0.001);

        confetti({
            particleCount: 1,
            startVelocity: 0,
            ticks: ticks,
            // Particles fall down, so skew the start towards the top.
            origin: {x: Math.random(), y: (Math.random() * skew) - 0.2},
            colors: ['#26ccff'],
            shapes: ['circle'],
            gravity: randomInRange(0.4, 0.6),
            scalar: randomInRange(0.4, 1),
            drift: randomInRange(-0.4, 0.4),
        });

        if (timeLeft > 0) {
            requestAnimationFrame(frame);
        }
    };
    frame();
};

const schoolConfetti = () => {
    const end = Date.now() + (15 * 1000);
    const root = getComputedStyle(document.documentElement);
    const colors = [root.getPropertyValue('--primary'), root.getPropertyValue('--secondary')];

    const frame = () => {
        confetti({particleCount: 2, angle: 60, spread: 55, origin: {x: 0}, colors: colors});
        confetti({particleCount: 2, angle: 120, spread: 55, origin: {x: 1}, colors: colors});
        if (Date.now() < end) {
            requestAnimationFrame(frame);
        }
    };
    frame();
};

/**
 * One burst of text or emoji particles.
 *
 * @param {String} content the text or emoji.
 * @param {Number} size the particle scale.
 */
const shoot = (content, size) => {
    const defaults = {
        spread: 360,
        ticks: 60,
        gravity: 0,
        decay: 0.96,
        startVelocity: 20,
        shapes: [confetti.shapeFromText({text: content, scalar: size})],
        scalar: size,
    };
    confetti({...defaults, particleCount: 30});
    confetti({...defaults, particleCount: 5, flat: true});
    confetti({...defaults, particleCount: 15, scalar: size / 2, shapes: ['circle']});
};

/**
 * Three quick bursts of text or emoji particles.
 *
 * @param {String} content the text or emoji.
 * @param {Number} size the particle scale.
 */
const customConfetti = (content, size) => {
    shoot(content, size);
    setTimeout(() => shoot(content, size), 100);
    setTimeout(() => shoot(content, size), 200);
};

/**
 * Throw confetti with one of the presets.
 *
 * @param {Object} settings
 * @param {String} settings.preset realistic, fireworks, snow, school, emoji or text.
 * @param {String} settings.text the text for the text preset.
 */
export const throwConfetti = (settings) => {
    switch (settings.preset) {
        case 'realistic':
            realisticConfetti();
            break;
        case 'fireworks':
            fireworksConfetti();
            break;
        case 'snow':
            snowConfetti();
            break;
        case 'school':
            schoolConfetti();
            break;
        case 'emoji':
            customConfetti('🦄', 8);
            break;
        case 'text':
            if (settings.text) {
                customConfetti(settings.text, 4);
            } else {
                realisticConfetti();
            }
            break;
        default:
            confetti();
            break;
    }
};

/**
 * Celebrate a correct answer, once per page.
 *
 * @param {Object} settings see throwConfetti().
 */
export const init = (settings) => {
    if (thrown || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }
    thrown = true;
    throwConfetti(settings);
};
