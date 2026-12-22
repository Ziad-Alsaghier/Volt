import * as THREE from 'three';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';

/**
 * Volt athlete figure.
 *
 * The body is a real anatomical base mesh (Blender Studio "Human Base Meshes",
 * CC0 - see LICENSES-3D.md) and the Volt kit is generated from that same
 * surface, so the figure has real anatomy instead of assembled primitives. The
 * member's measurements deform the mesh in the vertex shader: height, chest,
 * waist, hips, shoulders, thigh and calf girth, each clamped so no measurement
 * can produce a broken body.
 */

const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
const num = (v) => (Number.isFinite(Number(v)) ? Number(v) : 0);

/** Turns the member's measurements into clamped ratios around the base mesh. */
export function figureShape(measurements, gender) {
    const female = gender === 'female';
    const m = measurements || {};
    const ref = {
        height: female ? 1.639 : 1.69,
        chest: female ? 88 : 102,
        waist: female ? 68 : 82,
        hips: female ? 96 : 98,
        shoulder: female ? 38.3 : 45.9,
        thigh: female ? 57.6 : 56.8,
        calf: female ? 34.6 : 38.1,
        muscle: female ? 24 : 36,
        fat: female ? 24 : 15,
    };

    const heightCm = clamp(num(m.height_cm) || (female ? 165 : 178), 140, 215);
    const chestCm = clamp(num(m.chest_cm) || (female ? 88 : 102), 60, 170);
    const waistCm = clamp(num(m.waist_cm) || (female ? 68 : 82), 45, 170);
    const hipsCm = clamp(num(m.hips_cm) || (female ? 96 : 98), 60, 180);
    const shoulderCm = clamp(num(m.shoulder_cm) || chestCm * (female ? 0.435 : 0.45), 30, 60);
    const thighCm = clamp(num(m.thigh_cm) || hipsCm * (female ? 0.6 : 0.58), 38, 92);
    const calfCm = clamp(num(m.calf_cm) || thighCm * (female ? 0.6 : 0.67), 24, 58);
    const muscleKg = clamp(num(m.muscle_mass_kg) || ref.muscle, 10, 90);
    const fatPct = clamp(num(m.body_fat_pct) || ref.fat, 3, 55);

    const muscleIdx = clamp((muscleKg - ref.muscle) / 24, -1, 1);
    const fatIdx = clamp((fatPct - ref.fat) / 22, -1, 1);
    const ratio = (value, base, min, max) => clamp(value / base, min, max);

    return {
        baseHeight: ref.height,
        heightScale: clamp(heightCm / 100 / ref.height, 0.86, 1.18),
        chest: ratio(chestCm, ref.chest, 0.82, 1.26) * (1 + muscleIdx * 0.03),
        waist: ratio(waistCm, ref.waist, 0.78, 1.34) * (1 + fatIdx * 0.05),
        hips: ratio(hipsCm, ref.hips, 0.82, 1.22) * (1 + fatIdx * 0.04),
        shoulder: ratio(shoulderCm, ref.shoulder, 0.86, 1.18) * (1 + muscleIdx * 0.05),
        thigh: ratio(thighCm, ref.thigh, 0.82, 1.26) * (1 + muscleIdx * 0.04 + fatIdx * 0.03),
        calf: ratio(calfCm, ref.calf, 0.82, 1.26) * (1 + muscleIdx * 0.05),
    };
}

/** Vertex-shader deformation shared by the body and every kit piece. */
function withFigureDeform(material, uniforms) {
    material.onBeforeCompile = (shader) => {
        Object.assign(shader.uniforms, uniforms);
        shader.vertexShader = shader.vertexShader
            .replace('#include <common>', `#include <common>
                uniform float uHeight;
                uniform float uHeightScale;
                uniform float uChest;
                uniform float uWaist;
                uniform float uHips;
                uniform float uShoulder;
                uniform float uThigh;
                uniform float uCalf;
                float bandWeight(float y, float centre, float width) {
                    float d = (y - centre) / width;
                    return exp(-d * d);
                }
                float figureScale(vec3 pos) {
                    float h = pos.y;
                    float torsoMask = 1.0 - smoothstep(0.155, 0.235, abs(pos.x));
                    float limbMask = 1.0 - torsoMask;
                    float wChest = bandWeight(h, uHeight * 0.735, uHeight * 0.09);
                    float wWaist = bandWeight(h, uHeight * 0.615, uHeight * 0.08);
                    float wHips = bandWeight(h, uHeight * 0.52, uHeight * 0.08);
                    float wShoulder = bandWeight(h, uHeight * 0.80, uHeight * 0.06);
                    float wThigh = bandWeight(h, uHeight * 0.34, uHeight * 0.10);
                    float wCalf = bandWeight(h, uHeight * 0.14, uHeight * 0.07);
                    float torsoScale = 1.0 + (uChest - 1.0) * wChest + (uWaist - 1.0) * wWaist
                        + (uHips - 1.0) * wHips + (uShoulder - 1.0) * wShoulder * 0.8;
                    float limbScale = 1.0 + (uThigh - 1.0) * wThigh * 0.8 + (uCalf - 1.0) * wCalf * 0.8
                        + (uChest - 1.0) * wChest * 0.35;
                    return mix(torsoScale, limbScale, limbMask);
                }
            `)
            .replace('#include <beginnormal_vertex>', `#include <beginnormal_vertex>
                float nScale = figureScale(position);
                objectNormal.x /= max(0.7, nScale);
                objectNormal.z /= max(0.7, nScale);
                objectNormal = normalize(objectNormal);
            `)
            .replace('#include <begin_vertex>', `#include <begin_vertex>
                transformed.x *= figureScale(position);
                transformed.z *= figureScale(position);
                transformed.y *= uHeightScale;
            `);
    };
    material.customProgramCacheKey = () => 'volt-figure-deform';
    return material;
}

/**
 * Mounts the Volt athlete: the CC0 anatomical base mesh, deformed by the
 * member's measurements, lit in the panel's obsidian studio, with camera
 * presets, auto-rotate and a PNG snapshot.
 */
export function mountVoltCharacter3D(container, payload, options = {}) {
    if (!container) return null;

    const width = container.clientWidth || 400;
    const height = container.clientHeight || 460;
    const interactive = options.interactive !== false;
    const accent = payload.accentHex || '#E01B1B';
    const secondary = payload.secondaryHex || '#FF3B30';
    const gender = payload.gender === 'female' ? 'female' : 'male';
    const figureUrl = payload.figureUrl;

    if (!figureUrl) {
        if (typeof options.onFallback === 'function') options.onFallback();
        return null;
    }

    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({
            antialias: true,
            alpha: true,
            preserveDrawingBuffer: true,
            powerPreference: 'high-performance',
        });
    } catch {
        if (typeof options.onFallback === 'function') options.onFallback();
        return null;
    }
    if (!renderer.getContext()) {
        if (typeof options.onFallback === 'function') options.onFallback();
        return null;
    }

    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.setSize(width, height);
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFShadowMap;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.08;
    renderer.domElement.setAttribute('role', 'img');
    renderer.domElement.setAttribute('aria-label', options.ariaLabel || '3D member figure');

    container.innerHTML = '';
    container.appendChild(renderer.domElement);

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(34, width / height, 0.1, 40);
    camera.position.set(1.5, 1.25, 3.2);

    const controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.06;
    controls.target.set(0, 0.95, 0);
    controls.minDistance = 1.5;
    controls.maxDistance = 9.5;
    controls.maxPolarAngle = Math.PI * 0.52;
    controls.minPolarAngle = Math.PI * 0.14;
    controls.enablePan = false;
    controls.enabled = interactive;
    controls.autoRotate = Boolean(options.autoRotate);
    controls.autoRotateSpeed = 1.1;

    scene.add(new THREE.HemisphereLight('#FFFFFF', '#16161A', 1.35));

    const keyLight = new THREE.DirectionalLight('#FFFFFF', 2.35);
    keyLight.position.set(2.2, 4.0, 3.2);
    keyLight.castShadow = true;
    keyLight.shadow.mapSize.width = 1024;
    keyLight.shadow.mapSize.height = 1024;
    keyLight.shadow.bias = -0.0006;
    scene.add(keyLight);

    const fillLight = new THREE.DirectionalLight('#D8E6FF', 1.15);
    fillLight.position.set(-2.6, 2.2, 2.0);
    scene.add(fillLight);

    // Soft frontal bounce so the face and hands read at small sizes.
    const faceLight = new THREE.DirectionalLight('#FFEFE2', 0.7);
    faceLight.position.set(0.6, 1.9, 3.0);
    scene.add(faceLight);

    // Kept low and soft: a bright red rim behind the head reads as a streak in the hair.
    const rimLight = new THREE.PointLight(new THREE.Color(accent), 1.8, 7);
    rimLight.position.set(0, 1.15, -2.4);
    scene.add(rimLight);

    const underGlow = new THREE.PointLight(new THREE.Color(accent), 1.15, 2.2);
    underGlow.position.set(0, 0.18, 0.45);
    scene.add(underGlow);

    const podiumGroup = new THREE.Group();
    const baseDisc = new THREE.Mesh(
        new THREE.CylinderGeometry(0.82, 0.94, 0.08, 64),
        new THREE.MeshStandardMaterial({ color: '#111115', roughness: 0.25, metalness: 0.78 }),
    );
    baseDisc.position.y = -0.04;
    baseDisc.receiveShadow = true;
    podiumGroup.add(baseDisc);

    const glowRing = new THREE.Mesh(
        new THREE.TorusGeometry(0.845, 0.02, 16, 72),
        new THREE.MeshStandardMaterial({
            color: accent,
            emissive: new THREE.Color(accent),
            emissiveIntensity: 1.8,
            roughness: 0.2,
        }),
    );
    glowRing.rotation.x = Math.PI / 2;
    glowRing.position.y = 0.004;
    podiumGroup.add(glowRing);

    const outerTickRing = new THREE.Mesh(
        new THREE.TorusGeometry(1.02, 0.008, 12, 72),
        new THREE.MeshStandardMaterial({
            color: secondary,
            emissive: new THREE.Color(secondary),
            emissiveIntensity: 0.9,
            transparent: true,
            opacity: 0.66,
        }),
    );
    outerTickRing.rotation.x = Math.PI / 2;
    outerTickRing.position.y = 0.002;
    podiumGroup.add(outerTickRing);
    scene.add(podiumGroup);

    const uniforms = {
        uHeight: { value: 1.69 },
        uHeightScale: { value: 1 },
        uChest: { value: 1 },
        uWaist: { value: 1 },
        uHips: { value: 1 },
        uShoulder: { value: 1 },
        uThigh: { value: 1 },
        uCalf: { value: 1 },
    };

    const stage = new THREE.Group();
    scene.add(stage);

    let figureRoot = null;
    let mixer = null;
    let disposed = false;
    let rafId = null;
    let targetCamPos = null;
    let currentMeasurements = { ...(payload.measurements || {}) };
    let shape = figureShape(currentMeasurements, gender);

    const applyShape = (measurements) => {
        currentMeasurements = { ...currentMeasurements, ...(measurements || {}) };
        shape = figureShape(currentMeasurements, gender);
        uniforms.uHeight.value = shape.baseHeight;
        uniforms.uHeightScale.value = shape.heightScale;
        uniforms.uChest.value = shape.chest;
        uniforms.uWaist.value = shape.waist;
        uniforms.uHips.value = shape.hips;
        uniforms.uShoulder.value = shape.shoulder;
        uniforms.uThigh.value = shape.thigh;
        uniforms.uCalf.value = shape.calf;
        controls.target.set(0, focusHeight(), 0);
    };

    /**
     * The figure has to fit whatever box the panel gives it: on a phone the
     * stage is short and wide, so the camera pulls back until the whole body,
     * podium included, is inside the frame.
     */
    function focusHeight() {
        return shape.baseHeight * shape.heightScale * 0.52;
    }

    // Measured from the loaded figure so the frame is right in any container:
    // the phone stage is short and wide, the desktop stage is tall.
    let figureSpan = { height: shape.baseHeight * shape.heightScale, width: 0.62 };

    function fitDistance() {
        const vFov = THREE.MathUtils.degToRad(camera.fov);
        const aspect = Math.max(camera.aspect, 0.35);
        const halfHeight = (figureSpan.height / 2) * 1.18;
        const halfWidth = (figureSpan.width / 2) * 1.05;
        const distVertical = halfHeight / Math.tan(vFov / 2);
        const distHorizontal = halfWidth / Math.tan(Math.atan(Math.tan(vFov / 2) * aspect));
        return Math.min(Math.max(distVertical, distHorizontal, 2.0), 9.0);
    }

    function presetPosition(preset) {
        const d = fitDistance();
        const y = figureSpan.centreY ?? focusHeight();
        if (preset === 'front') return new THREE.Vector3(0, y + d * 0.03, d);
        if (preset === 'back') return new THREE.Vector3(0, y + d * 0.03, -d);
        return new THREE.Vector3(d * 0.42, y + d * 0.07, d * 0.88);
    }

    let userMovedCamera = false;
    controls.addEventListener('start', () => { userMovedCamera = true; });

    applyShape({});

    const loader = new GLTFLoader();
    loader.load(
        figureUrl,
        (gltf) => {
            if (disposed) return;
            figureRoot = gltf.scene;

            const KIT_COLOURS = {
                fabric: new THREE.Color('#17171F'),
                trousers: new THREE.Color('#101017'),
                shoes: new THREE.Color('#0B0B0F'),
            };

            // Skin, hair, eyes and brows stay as authored; every other material on the
            // pack's meshes is clothing and takes the Volt kit colour for its body part.
            const SKIN_TONE = new THREE.Color('#C98F63');
            const NATURAL_MATERIAL = /^(skin|skin_darker|hair|hair_blond|hair_brown|eyebrows|eye|brown)$/;

            figureRoot.traverse((node) => {
                if (!node.isMesh) return;
                node.castShadow = true;
                node.receiveShadow = true;
                node.frustumCulled = false;

                const part = (node.name || '').toLowerCase();
                const kitColour = part.includes('feet')
                    ? KIT_COLOURS.shoes
                    : part.includes('legs')
                        ? KIT_COLOURS.trousers
                        : KIT_COLOURS.fabric;

                const materials = Array.isArray(node.material) ? node.material : [node.material];
                materials.forEach((material) => {
                    if (!material) return;
                    const name = (material.name || '').toLowerCase().trim();
                    const isNatural = NATURAL_MATERIAL.test(name);

                    if (isNatural) {
                        material.roughness = /hair|brow/.test(name) ? 0.55 : 0.62;
                        material.metalness = 0.02;
                        // The packs ship a darker skin for the jaw and neck, which reads as a
                        // beard shadow on both genders; keep the whole skin one tone.
                        if (name === 'skin_darker') material.color.copy(SKIN_TONE);
                        if (name === 'eye') material.color.set('#2B2119');
                    } else {
                        material.color.copy(kitColour);
                        material.roughness = 0.74;
                        material.metalness = 0.05;
                    }

                    material.transparent = false;
                    material.opacity = 1;
                    material.depthWrite = true;
                    material.side = THREE.FrontSide;
                    if (material.map) material.map.colorSpace = THREE.SRGBColorSpace;
                    withFigureDeform(material, uniforms);
                    material.needsUpdate = true;
                });
            });

            if (gltf.animations && gltf.animations.length) {
                const idleClip = gltf.animations.find((clip) => /idle/i.test(clip.name)) || gltf.animations[0];
                mixer = new THREE.AnimationMixer(figureRoot);
                const action = mixer.clipAction(idleClip);
                action.play();
            }

            // A slight three-quarter turn reads better than a flat frontal pose.
            figureRoot.rotation.y = -0.32;

            // Centre the figure on the podium whatever the export's origin is.
            const box = new THREE.Box3().setFromObject(figureRoot);
            if (Number.isFinite(box.min.y)) {
                const centre = box.getCenter(new THREE.Vector3());
                figureRoot.position.set(-centre.x, -box.min.y, -centre.z);
                figureSpan = {
                    height: Math.max(box.max.y - box.min.y, 0.5),
                    width: Math.max(box.max.x - box.min.x, box.max.z - box.min.z, 0.3),
                    centreY: (box.max.y - box.min.y) * 0.44,
                };
            }
            stage.add(figureRoot);

            camera.position.copy(presetPosition('hero'));
            controls.target.set(0, focusHeight(), 0);
            controls.update();

            if (typeof options.onLoaded === 'function') options.onLoaded();
        },
        undefined,
        () => {
            if (typeof options.onFallback === 'function') options.onFallback();
        },
    );

    const setPose = () => {
        // The base mesh already stands in a relaxed pose; the idle sway below
        // keeps the figure alive without a rig.
    };

    const setCameraPreset = (preset) => {
        controls.autoRotate = false;
        userMovedCamera = false;
        controls.target.set(0, focusHeight(), 0);
        targetCamPos = presetPosition(preset);
    };

    const setAutoRotate = (enabled) => {
        controls.autoRotate = Boolean(enabled);
    };

    const takeSnapshot = () => {
        renderer.render(scene, camera);
        const link = document.createElement('a');
        link.download = `volt-3d-${(payload.code || 'athlete').toLowerCase()}.png`;
        link.href = renderer.domElement.toDataURL('image/png');
        link.click();
    };

    const clock = new THREE.Clock();
    const animate = () => {
        if (disposed) return;
        rafId = requestAnimationFrame(animate);
        const t = clock.getElapsedTime();

        if (targetCamPos) {
            camera.position.lerp(targetCamPos, 0.09);
            if (camera.position.distanceTo(targetCamPos) < 0.03) {
                targetCamPos = null;
            }
        }

        outerTickRing.rotation.z = t * 0.35;
        glowRing.material.emissiveIntensity = 1.5 + Math.sin(t * 2.2) * 0.3;
        stage.rotation.y = Math.sin(t * 0.3) * 0.014;
        if (mixer) mixer.update(1 / 60);

        controls.update();
        renderer.render(scene, camera);
    };
    animate();

    const observer = new ResizeObserver((entries) => {
        for (const entry of entries) {
            const w = entry.contentRect.width;
            const h = entry.contentRect.height;
            if (w > 10 && h > 10) {
                camera.aspect = w / h;
                camera.updateProjectionMatrix();
                renderer.setSize(w, h);
                if (!userMovedCamera) {
                    controls.target.set(0, focusHeight(), 0);
                    targetCamPos = presetPosition('hero');
                }
            }
        }
    });
    observer.observe(container);

    return {
        setPose,
        setCameraPreset,
        setAutoRotate,
        updateMeasurements: applyShape,
        takeSnapshot,
        dispose() {
            disposed = true;
            if (rafId !== null) cancelAnimationFrame(rafId);
            observer.disconnect();
            controls.dispose();
            if (mixer) {
                mixer.stopAllAction();
                mixer.uncacheRoot(figureRoot);
            }
            if (figureRoot) {
                figureRoot.traverse((node) => {
                    if (node.isMesh) {
                        node.geometry.dispose();
                        if (Array.isArray(node.material)) node.material.forEach((m) => m.dispose());
                        else if (node.material) node.material.dispose();
                    }
                });
            }
            renderer.dispose();
            if (renderer.domElement.parentNode === container) {
                container.removeChild(renderer.domElement);
            }
        },
    };
}

/**
 * Computes anatomical scale multipliers from real body measurements (height, weight, fat, muscle, chest, waist, hips).
 */
function computeBodyMorphFactors(measurements, gender) {
    const isFemale = gender === 'female';
    const baseHeight = isFemale ? 165 : 178;
    const baseWeight = isFemale ? 62 : 78;
    const baseFat = isFemale ? 22 : 15;
    const baseMuscle = isFemale ? 25 : 36;
    const baseChest = isFemale ? 90 : 102;
    const baseWaist = isFemale ? 68 : 82;
    const baseHips = isFemale ? 96 : 98;

    const h = Number(measurements?.height_cm) || baseHeight;
    const w = Number(measurements?.weight_kg) || baseWeight;
    const fat = Number(measurements?.body_fat_pct) || baseFat;
    const muscle = Number(measurements?.muscle_mass_kg) || baseMuscle;
    const chest = Number(measurements?.chest_cm) || baseChest;
    const waist = Number(measurements?.waist_cm) || baseWaist;
    const hips = Number(measurements?.hips_cm) || baseHips;

    const clamp = (v, min, max) => Math.max(min, Math.min(max, v));

    const heightScale = clamp(h / baseHeight, 0.78, 1.24);
    // Relative mass index independent of height
    const baseBmi = baseWeight / ((baseHeight / 100) ** 2);
    const currentBmi = w / ((Math.max(120, h) / 100) ** 2);
    const massRatio = clamp(Math.sqrt(currentBmi / baseBmi), 0.76, 1.48);

    const fatFactor = clamp((fat - baseFat) / 30, -0.18, 0.36);
    const muscleFactor = clamp((muscle - baseMuscle) / 28, -0.18, 0.34);

    const chestRatio = clamp(chest / baseChest, 0.80, 1.38);
    const waistRatio = clamp(waist / baseWaist, 0.74, 1.52);
    const hipsRatio = clamp(hips / baseHips, 0.78, 1.42);

    return {
        heightScale,
        massRatio,
        hipWidth: clamp(hipsRatio * (0.72 + 0.28 * massRatio) * (1 + fatFactor * 0.28), 0.78, 1.48),
        waistWidth: clamp(waistRatio * (0.68 + 0.32 * massRatio) * (1 + fatFactor * 0.45 - muscleFactor * 0.08), 0.72, 1.58),
        chestWidth: clamp(chestRatio * (0.70 + 0.30 * massRatio) * (1 + muscleFactor * 0.30 + fatFactor * 0.14), 0.80, 1.42),
        shoulderWidth: clamp((0.82 + 0.18 * massRatio) * (1 + muscleFactor * 0.24), 0.85, 1.32),
        armBulk: clamp((0.78 + 0.22 * massRatio) * (1 + muscleFactor * 0.35 + fatFactor * 0.22), 0.76, 1.45),
        legBulk: clamp((0.76 + 0.24 * massRatio) * (1 + muscleFactor * 0.25 + fatFactor * 0.28), 0.76, 1.48),
        depthBoost: clamp(massRatio * (1 + fatFactor * 0.42), 0.76, 1.55),
    };
}

/**
 * Mounts a WebGL vertex-warped transparent PNG body viewer.
 * Warps ONLY body zones (chest, waist, hips, legs, height) while keeping
 * HEAD, FACE, SHOES, and PODIUM 100% undistorted!
 */
export function mountVoltPngWarp(container, payload, options = {}) {
    if (!container || !payload?.studioUrl) return null;

    const width = container.clientWidth || 380;
    const height = container.clientHeight || 480;
    const aspect = width / Math.max(1, height);

    const scene = new THREE.Scene();
    const viewH = 2.18;
    const camera = new THREE.OrthographicCamera(
        (-viewH * aspect) / 2,
        (viewH * aspect) / 2,
        viewH / 2,
        -viewH / 2,
        0.1,
        10,
    );
    camera.position.z = 2;

    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({
            antialias: true,
            alpha: true,
            preserveDrawingBuffer: true,
            powerPreference: 'high-performance',
        });
    } catch {
        return null;
    }

    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.setSize(width, height);
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    container.innerHTML = '';
    container.appendChild(renderer.domElement);

    const isFemale = payload.gender === 'female';
    let currentMeasurements = { ...(payload.measurements || {}) };
    let mesh = null;
    let basePos = null;
    let tex = null;
    let disposed = false;
    let rafId = null;

    const gauss = (v, center, sigma) => Math.exp(-(((v - center) / sigma) ** 2));

    const applyBodyWarp = (breathOffset = 0) => {
        if (!mesh || !basePos) return;
        const pos = mesh.geometry.attributes.position;
        const uv = mesh.geometry.attributes.uv;
        const f = computeBodyMorphFactors(currentMeasurements, payload.gender);

        const chestD = f.chestWidth - 1;
        const waistD = f.waistWidth - 1;
        const hipD = f.hipWidth - 1;
        const legD = f.legBulk - 1;
        const hDelta = f.heightScale - 1;

        // Vertical head/body anchors
        const headStart = isFemale ? 0.80 : 0.82;

        for (let i = 0; i < pos.count; i++) {
            const ox = basePos[i * 3];
            const oy = basePos[i * 3 + 1];
            const oz = basePos[i * 3 + 2];
            const v = uv.getY(i); // 0 = bottom shoes, 1 = top of head

            // Smooth anatomical zone weights (head & shoes stay 0.0 -> undistorted!)
            const wChest = gauss(v, isFemale ? 0.68 : 0.70, 0.095);
            const wWaist = gauss(v, isFemale ? 0.54 : 0.56, 0.085);
            const wHips = gauss(v, isFemale ? 0.44 : 0.46, 0.085);
            const wLegs = gauss(v, 0.25, 0.14);

            // Hard lock head & face (fade smoothly to 0 above neck) + lock shoes (below 0.07)
            const bodyMask =
                THREE.MathUtils.smoothstep(v, 0.05, 0.13) *
                (1 - THREE.MathUtils.smoothstep(v, headStart - 0.07, headStart + 0.02));

            // Horizontal body morph ONLY (zero stretching of face/podium!)
            const xScale =
                1 +
                bodyMask * (
                    chestD * wChest * 0.92 +
                    waistD * wWaist * 0.95 +
                    hipD * wHips * 0.9 +
                    legD * wLegs * 0.68 +
                    breathOffset * wChest * 0.014
                );

            // Vertical height adjustment: lengthen/shorten legs+torso, keep shoes at y=0 and head undistorted!
            let ny = oy;
            const bottomY = -1.02;
            const normV = Math.max(0, Math.min(1, v));
            if (normV < headStart) {
                // Smoothly stretch/compress body below neck
                ny = bottomY + (oy - bottomY) * (1 + hDelta * 0.85 * THREE.MathUtils.smoothstep(normV, 0.02, 0.14));
            } else {
                // Shift head up/down rigidly by exact neck displacement (no face stretching!)
                const neckBaseY = bottomY + (headStart * 1.98);
                const neckShift = (headStart * 1.98) * hDelta * 0.85;
                ny = oy + neckShift + (oy - neckBaseY) * 0.0;
            }

            pos.setXYZ(i, ox * Math.max(0.76, Math.min(1.42, xScale)), ny, oz);
        }

        pos.needsUpdate = true;
    };

    const texLoader = new THREE.TextureLoader();
    texLoader.load(payload.studioUrl, (loadedTex) => {
        if (disposed) {
            loadedTex.dispose();
            return;
        }
        tex = loadedTex;
        tex.colorSpace = THREE.SRGBColorSpace;
        tex.minFilter = THREE.LinearFilter;
        tex.magFilter = THREE.LinearFilter;

        const imgAspect = loadedTex.image.width / Math.max(1, loadedTex.image.height);
        const planeH = 1.98;
        const planeW = planeH * imgAspect;

        const geo = new THREE.PlaneGeometry(planeW, planeH, 48, 96);
        geo.translate(0, -1.02 + planeH / 2, 0);
        basePos = new Float32Array(geo.attributes.position.array);

        const mat = new THREE.MeshBasicMaterial({
            map: tex,
            transparent: true,
            alphaTest: 0.01,
            side: THREE.DoubleSide,
        });

        mesh = new THREE.Mesh(geo, mat);
        scene.add(mesh);
        applyBodyWarp(0);
    });

    const clock = new THREE.Clock();
    const animate = () => {
        if (disposed) return;
        rafId = requestAnimationFrame(animate);
        applyBodyWarp(Math.sin(clock.getElapsedTime() * 2.1));
        renderer.render(scene, camera);
    };
    animate();

    const ro = new ResizeObserver((entries) => {
        for (const entry of entries) {
            const w = entry.contentRect.width;
            const h = entry.contentRect.height;
            if (w > 10 && h > 10) {
                const a = w / h;
                camera.left = (-viewH * a) / 2;
                camera.right = (viewH * a) / 2;
                camera.updateProjectionMatrix();
                renderer.setSize(w, h);
            }
        }
    });
    ro.observe(container);

    return {
        updateMeasurements(next) {
            currentMeasurements = { ...currentMeasurements, ...(next || {}) };
            applyBodyWarp(0);
        },
        takeSnapshot() {
            renderer.render(scene, camera);
            const link = document.createElement('a');
            link.download = `volt-body-${(payload.code || 'athlete').toLowerCase()}.png`;
            link.href = renderer.domElement.toDataURL('image/png');
            link.click();
        },
        dispose() {
            disposed = true;
            if (rafId !== null) cancelAnimationFrame(rafId);
            ro.disconnect();
            if (mesh) {
                mesh.geometry.dispose();
                mesh.material.dispose();
            }
            if (tex) tex.dispose();
            renderer.dispose();
            if (renderer.domElement.parentNode === container) {
                container.removeChild(renderer.domElement);
            }
        },
    };
}


window.VoltCharacter3D = { mount: mountVoltCharacter3D, mountPngWarp: mountVoltPngWarp };
