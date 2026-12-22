// A food-photo interaction inspired by shader galleries, using the shop's own image.
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

document.querySelectorAll('[data-bakery-hero]').forEach((figure) => {
    const image = figure.querySelector('img');
    let scene, camera, renderer, material, geometry, texture, canvas;
    let loading, frame = 0, strength = 0, target = 0, visible = true;
    const pointer = { x: 0.5, y: 0.5 };

    const stop = () => {
        cancelAnimationFrame(frame);
        frame = 0;
        strength = target = 0;
        if (canvas) canvas.hidden = true;
    };

    const resize = () => {
        if (!renderer) return;
        const { width, height } = figure.getBoundingClientRect();
        renderer.setSize(width, height, false);
        material.uniforms.aspect.value = width / Math.max(height, 1);
        const photoAspect = image.naturalWidth / image.naturalHeight;
        material.uniforms.fit.value.set(Math.min(1, width / height / photoAspect), Math.min(1, photoAspect / (width / height)));
    };

    const render = (time) => {
        frame = 0;
        if (!visible || document.hidden || reducedMotion.matches) return stop();
        strength += (target - strength) * 0.12;
        material.uniforms.pointer.value.lerp(pointer, 0.12);
        material.uniforms.strength.value = strength;
        material.uniforms.time.value = time / 1000;
        renderer.render(scene, camera);
        if (target === 0 && strength < 0.002) return stop();
        frame = requestAnimationFrame(render);
    };

    const initialize = async () => {
        const THREE = await import('three');
        if (reducedMotion.matches) return;
        texture = await new THREE.TextureLoader().loadAsync(image.currentSrc || image.src);
        canvas = document.createElement('canvas');
        canvas.className = 'bakery-photo-canvas';
        canvas.setAttribute('aria-hidden', 'true');
        canvas.hidden = true;
        renderer = new THREE.WebGLRenderer({ canvas, antialias: false, powerPreference: 'low-power' });
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 1.5));
        scene = new THREE.Scene();
        camera = new THREE.OrthographicCamera(-1, 1, 1, -1, 0, 1);
        geometry = new THREE.PlaneGeometry(2, 2);
        material = new THREE.ShaderMaterial({
            uniforms: {
                photo: { value: texture }, time: { value: 0 }, strength: { value: 0 },
                pointer: { value: new THREE.Vector2(0.5, 0.5) },
                fit: { value: new THREE.Vector2(1, 1) }, aspect: { value: 1 },
            },
            vertexShader: `varying vec2 imageUv;
                void main() { imageUv = uv; gl_Position = vec4(position, 1.0); }`,
            fragmentShader: `
                uniform sampler2D photo;
                uniform float time, strength, aspect;
                uniform vec2 pointer, fit;
                varying vec2 imageUv;
                void main() {
                    vec2 delta = (imageUv - pointer) * vec2(aspect, 1.0);
                    float distanceToPointer = length(delta);
                    float ripple = sin(distanceToPointer * 30.0 - time * 6.0)
                        * exp(-distanceToPointer * 5.0) * 0.018 * strength;
                    vec2 photoUv = imageUv * fit + vec2(0.63, 0.5) * (1.0 - fit);
                    photoUv += normalize(delta + vec2(0.0001)) * ripple * fit;
                    gl_FragColor = texture2D(photo, clamp(photoUv, 0.0, 1.0));
                }`,
            depthTest: false, depthWrite: false,
        });
        scene.add(new THREE.Mesh(geometry, material));
        figure.append(canvas);
        resize();
    };

    figure.addEventListener('pointermove', async (event) => {
        if (event.pointerType !== 'mouse' || reducedMotion.matches) return;
        const rect = figure.getBoundingClientRect();
        pointer.x = (event.clientX - rect.left) / rect.width;
        pointer.y = 1 - (event.clientY - rect.top) / rect.height;
        target = 1;
        try {
            loading ??= initialize();
            await loading;
            if (!renderer || !target || !visible || document.hidden || reducedMotion.matches) return;
            canvas.hidden = false;
            if (!frame) frame = requestAnimationFrame(render);
        } catch {
            stop(); // The original image remains visible if WebGL is unavailable.
        }
    });
    figure.addEventListener('pointerleave', () => { target = 0; });
    new ResizeObserver(resize).observe(figure);
    new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        if (!visible) stop();
    }).observe(figure);
    document.addEventListener('visibilitychange', () => { if (document.hidden) stop(); });
    reducedMotion.addEventListener('change', stop);
    window.addEventListener('pagehide', () => {
        stop();
        renderer?.dispose(); geometry?.dispose(); material?.dispose(); texture?.dispose();
    });
});
