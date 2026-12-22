import { Component, createElement } from 'react';
import { createRoot } from 'react-dom/client';
import { EmeraldHorizonBackground } from '@designcodeio/threeui/components/EmeraldHorizonBackground';
import { LiquidFormBackground } from '@designcodeio/threeui/components/LiquidFormBackground';
import { RibbonFieldBackground } from '@designcodeio/threeui/components/RibbonFieldBackground';
import { OrbitalSphereBackground } from '@designcodeio/threeui/components/OrbitalSphereBackground';
import '@designcodeio/threeui/style.css';

// A missing WebGL context must never affect the banner's content or controls.
class BackgroundBoundary extends Component {
    state = { failed: false };
    static getDerivedStateFromError() { return { failed: true }; }
    componentDidCatch() { this.props.onFailure(); }
    render() { return this.state.failed ? null : this.props.children; }
}

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const effects = {
    horizon: { component: EmeraldHorizonBackground, props: {}, description: '' },
    liquid: {
        component: LiquidFormBackground,
        props: { tintHue: 35, tintAmount: 0.55, mouseAmount: 0.65, morph: 1.3 },
        description: 'Liquid Form · Di chuột để xoay góc nhìn',
    },
    ribbon: {
        component: RibbonFieldBackground,
        props: { hue: 0, saturation: 1, brightness: 1.25, pointerAmount: 1.5 },
        description: 'Ribbon Field · Di chuột để uốn dải sáng',
    },
    orbital: {
        component: OrbitalSphereBackground,
        props: { hue: 0, scale: 0.92, particleSize: 0.02, particleOpacity: 1, orbitOpacity: 0.7, className: 'brand-orbital' },
        description: 'Orbital Sphere · Những quỹ đạo đang chuyển động',
    },
};

document.querySelectorAll('[data-threeui-horizon]').forEach((element) => {
    const scene = element.closest('[data-threeui-scene]');
    const button = scene?.querySelector('[data-threeui-toggle]');
    const presets = scene?.querySelectorAll('[data-threeui-preset]') ?? [];
    let effect = element.dataset.threeuiEffect ?? 'horizon';
    let root = null;
    let visible = false;
    let paused = reducedMotion.matches;
    let failed = false;

    const update = () => {
        element.style.pointerEvents = paused ? 'none' : '';
        if (button) {
            button.hidden = failed;
            button.setAttribute('aria-label', paused ? 'Bật chuyển động' : 'Dừng chuyển động');
            button.querySelector('[data-threeui-toggle-label]').textContent = paused ? 'Bật chuyển động' : 'Dừng chuyển động';
        }

        presets.forEach((preset) => preset.setAttribute('aria-pressed', String(preset.dataset.threeuiPreset === effect)));
        const description = scene?.querySelector('[data-threeui-description]');
        if (description) description.textContent = effects[effect].description;

        if (visible && !document.hidden && !failed) {
            root ??= createRoot(element);
            root.render(createElement(BackgroundBoundary, {
                key: `${effect}-${paused}`,
                onFailure: () => {
                    failed = true;
                    if (button) button.hidden = true;
                    const status = scene?.querySelector('[data-threeui-status]');
                    if (status) {
                        status.hidden = false;
                        status.textContent = 'Trình duyệt chưa bật được WebGL. Hãy thử bật tăng tốc phần cứng rồi tải lại trang.';
                    }
                },
            }, createElement(effects[effect].component, {
                ...effects[effect].props,
                speed: paused ? 0 : Number(element.dataset.speed ?? 1),
                ...(effect === 'horizon' ? { hue: Number(element.dataset.hue ?? 0) } : {}),
            })));
        } else if (root) {
            root.unmount();
            root = null;
        }
    };

    const observer = new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        update();
    });
    observer.observe(element);
    reducedMotion.addEventListener('change', () => {
        paused = reducedMotion.matches;
        update();
    });
    document.addEventListener('visibilitychange', update);
    button?.addEventListener('click', () => {
        paused = !paused;
        update();
    });
    presets.forEach((preset) => preset.addEventListener('click', () => {
        effect = preset.dataset.threeuiPreset;
        paused = false;
        update();
    }));
});
