export const unit = (x) => Math.max(0, Math.min(1, x));
const ease = (x) => { const p = unit(x); return p * p * (3 - 2 * p); };
const mix = (a, b, p) => a + (b - a) * p;
export function arrangement(progress) {
    const p = unit(progress);
    const enter = ease(p / .30);
    const silver = ease((p - .34) / .29);
    const gold = ease((p - .67) / .30);
    return {
        enter, silver, gold,
        focus: gold > .54 ? 2 : silver > .54 ? 1 : 0,
        rings: [
            [mix(mix(68.2, 50, enter), 24, silver), mix(mix(47.8, 51, enter), 53, silver), mix(mix(36, 27, enter), 17.5, silver), mix(-12 * enter, -21, silver), 1 - .40 * silver],
            [mix(mix(117, 50, silver), 76, gold), mix(mix(58, 51, silver), 53, gold) - 20 * Math.sin(Math.PI * gold), mix(mix(14, 33, silver), 18, gold), mix(mix(12, -4, silver), 12, gold), 1 - .38 * gold],
            [mix(116, 50, gold), mix(65, 51, gold) + 2 * Math.sin(Math.PI * gold), mix(15, 34, gold), mix(-15, 0, gold), 1],
        ],
    };
}

// A critically damped follower keeps velocity between frames. Only the artwork coasts.
export function coastScroll(position, velocity, target, elapsedMs) {
    const frequency = .010;
    const speedLimit = .00105;
    const elapsed = Math.max(0, Math.min(26, elapsedMs));
    if (!elapsed) return { position, velocity };
    const difference = position - target;
    const impulse = velocity + frequency * difference;
    const decay = Math.exp(-frequency * elapsed);
    const predicted = target + (difference + impulse * elapsed) * decay;
    const predictedVelocity = (velocity - frequency * impulse * elapsed) * decay;
    const maxMove = speedLimit * elapsed;
    const next = unit(position + Math.max(-maxMove, Math.min(maxMove, predicted - position)));
    const speed = Math.max(-speedLimit, Math.min(speedLimit, predictedVelocity));
    const crossed = difference !== 0 && difference * (next - target) <= 0 && speed * difference < 0;
    if (crossed || (Math.abs(next - target) < .00024 && Math.abs(speed) < .000009)) {
        return { position: target, velocity: 0 };
    }
    return { position: next, velocity: next === 0 || next === 1 ? 0 : speed };
}