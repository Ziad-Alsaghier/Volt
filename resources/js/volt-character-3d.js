import * as THREE from 'three';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';

/**
 * Generates a crisp Volt Gym chest/back logo badge texture using the actual logo image.
 */
function buildVoltLogoTexture(logoImg, accentColor = '#E01B1B', label = 'VOLT GYM') {
    const canvas = document.createElement('canvas');
    canvas.width = 512;
    canvas.height = 512;
    const ctx = canvas.getContext('2d');

    ctx.clearRect(0, 0, 512, 512);

    // Sleek dark obsidian badge card with glowing Volt border
    ctx.fillStyle = 'rgba(10, 10, 14, 0.92)';
    ctx.beginPath();
    ctx.roundRect(24, 24, 464, 464, 48);
    ctx.fill();

    ctx.strokeStyle = accentColor;
    ctx.lineWidth = 10;
    ctx.stroke();

    if (logoImg && logoImg.complete && logoImg.naturalWidth > 0) {
        ctx.save();
        ctx.beginPath();
        ctx.roundRect(68, 56, 376, 290, 28);
        ctx.clip();
        ctx.drawImage(logoImg, 68, 56, 376, 290);
        ctx.restore();
    } else {
        // Fallback crisp lightning V emblem
        ctx.fillStyle = accentColor;
        ctx.beginPath();
        ctx.moveTo(285, 86);
        ctx.lineTo(185, 240);
        ctx.lineTo(255, 240);
        ctx.lineTo(222, 345);
        ctx.lineTo(335, 195);
        ctx.lineTo(265, 195);
        ctx.closePath();
        ctx.fill();
    }

    ctx.textAlign = 'center';
    ctx.fillStyle = '#FFFFFF';
    ctx.font = '900 44px "Barlow Condensed", "Inter", sans-serif';
    ctx.fillText('VOLT GYM', 256, 405);

    ctx.fillStyle = accentColor;
    ctx.font = '800 28px "Barlow Condensed", "Inter", sans-serif';
    ctx.fillText((label || 'MEMBER').slice(0, 16).toUpperCase(), 256, 448);

    const tex = new THREE.CanvasTexture(canvas);
    tex.colorSpace = THREE.SRGBColorSpace;
    tex.anisotropy = 4;
    tex.needsUpdate = true;
    return tex;
}

/**
 * Finds skeleton bones regardless of Mixamo prefix (`mixamorig:Hips` vs `Hips`).
 */
function findBone(root, name) {
    const target = name.toLowerCase();
    let found = null;
    root.traverse((obj) => {
        if (found) return;
        const clean = (obj.name || '').toLowerCase().replace(/^mixamorig:?/i, '');
        if (clean === target) {
            found = obj;
        }
    });
    return found;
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
 * Mounts the REAL human GLB 3D character with live bone-level body morphing,
 * Volt Gym jersey recoloring & chest/back logo badge plates, glowing status podium,
 * 3 smooth poses, camera presets, auto-rotate, and PNG snapshot download.
 */
export function mountVoltCharacter3D(container, payload, options = {}) {
    if (!container) return null;

    const width = container.clientWidth || 400;
    const height = container.clientHeight || 460;
    const interactive = options.interactive !== false;
    const accent = payload.accentHex || '#E01B1B';
    const secondary = payload.secondaryHex || '#FF3B30';
    const isFemale = payload.gender === 'female';
    const modelUrl = payload.modelUrl || null;

    if (!modelUrl) {
        if (typeof options.onFallback === 'function') options.onFallback();
        return null;
    }

    const scene = new THREE.Scene();

    const camera = new THREE.PerspectiveCamera(34, width / height, 0.1, 40);
    camera.position.set(0.55, 1.28, 3.35);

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

    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.setSize(width, height);
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.18;

    container.innerHTML = '';
    container.appendChild(renderer.domElement);

    const controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.06;
    controls.target.set(0, 0.94, 0);
    controls.minDistance = 1.45;
    controls.maxDistance = 5.2;
    controls.maxPolarAngle = Math.PI * 0.52;
    controls.minPolarAngle = Math.PI * 0.14;
    controls.enablePan = false;
    controls.enabled = interactive;
    controls.autoRotate = Boolean(options.autoRotate);
    controls.autoRotateSpeed = 1.2;

    // ─── Dramatic Obsidian Studio Lighting ──────────────────────────────
    const hemi = new THREE.HemisphereLight('#FFFFFF', '#18181B', 1.1);
    scene.add(hemi);

    const keyLight = new THREE.DirectionalLight('#FFFFFF', 2.2);
    keyLight.position.set(2.4, 4.2, 3.4);
    keyLight.castShadow = true;
    keyLight.shadow.mapSize.width = 1024;
    keyLight.shadow.mapSize.height = 1024;
    keyLight.shadow.bias = -0.0005;
    scene.add(keyLight);

    const fillLight = new THREE.DirectionalLight('#D8E6FF', 0.9);
    fillLight.position.set(-2.6, 2.2, 2.2);
    scene.add(fillLight);

    const rimLight = new THREE.PointLight(new THREE.Color(accent), 7.0, 9);
    rimLight.position.set(0, 1.85, -2.0);
    scene.add(rimLight);

    const underGlow = new THREE.PointLight(new THREE.Color(accent), 2.8, 3.4);
    underGlow.position.set(0, 0.2, 0.5);
    scene.add(underGlow);

    // ─── Illuminated Volt Obsidian Podium ───────────────────────────────
    const podiumGroup = new THREE.Group();
    const baseDisc = new THREE.Mesh(
        new THREE.CylinderGeometry(0.84, 0.95, 0.08, 64),
        new THREE.MeshStandardMaterial({ color: '#111115', roughness: 0.25, metalness: 0.78 }),
    );
    baseDisc.position.y = -0.04;
    baseDisc.receiveShadow = true;
    podiumGroup.add(baseDisc);

    const glowRing = new THREE.Mesh(
        new THREE.TorusGeometry(0.86, 0.022, 16, 72),
        new THREE.MeshStandardMaterial({
            color: accent,
            emissive: new THREE.Color(accent),
            emissiveIntensity: 1.9,
            roughness: 0.2,
        }),
    );
    glowRing.rotation.x = Math.PI / 2;
    glowRing.position.y = 0.004;
    podiumGroup.add(glowRing);

    const outerTickRing = new THREE.Mesh(
        new THREE.TorusGeometry(1.04, 0.009, 12, 72),
        new THREE.MeshStandardMaterial({
            color: secondary,
            emissive: new THREE.Color(secondary),
            emissiveIntensity: 0.9,
            transparent: true,
            opacity: 0.68,
        }),
    );
    outerTickRing.rotation.x = Math.PI / 2;
    outerTickRing.position.y = 0.002;
    podiumGroup.add(outerTickRing);
    scene.add(podiumGroup);

    // Runtime state
    let disposed = false;
    let rafId = null;
    let modelRoot = null;
    let mixer = null;
    let danceAction = null;
    let bones = {};
    let baseRot = {};
    let baseScale = {};
    let activePose = options.pose || 'idle';
    let currentMeasurements = payload.measurements || {};
    let targetCamPos = null;
    let logoTex = null;
    let chestBadge = null;
    let backBadge = null;

    // Ground character neatly inside normalized height
    let baseModelScale = 1;
    let baseModelY = 0;

    // Apply Volt Gym Logo onto chest & back plates attached directly to the spine bone
    const attachVoltLogos = (spine2Bone, img) => {
        if (!spine2Bone) return;
        if (chestBadge) chestBadge.parent?.remove(chestBadge);
        if (backBadge) backBadge.parent?.remove(backBadge);
        if (logoTex) logoTex.dispose();

        logoTex = buildVoltLogoTexture(img, accent, payload.backLabel || (isFemale ? 'ATHLETE' : 'MEMBER'));
        const badgeMat = new THREE.MeshBasicMaterial({
            map: logoTex,
            transparent: true,
            depthWrite: true,
        });

        // Estimate local scale of Spine2 to keep badge proportions crisp on both RPM and Mixamo
        const wScale = new THREE.Vector3();
        spine2Bone.getWorldScale(wScale);
        const s = Math.max(0.001, wScale.x);

        // Chest logo badge
        const frontSize = (isFemale ? 0.145 : 0.165) / s;
        chestBadge = new THREE.Mesh(new THREE.PlaneGeometry(frontSize, frontSize), badgeMat);
        chestBadge.position.set(0, (isFemale ? 0.04 : 0.05) / s, (isFemale ? 0.148 : 0.165) / s);
        spine2Bone.add(chestBadge);

        // Back logo badge
        const backSize = (isFemale ? 0.175 : 0.21) / s;
        backBadge = new THREE.Mesh(new THREE.PlaneGeometry(backSize, backSize), badgeMat);
        backBadge.position.set(0, (isFemale ? 0.05 : 0.06) / s, -(isFemale ? 0.14 : 0.16) / s);
        backBadge.rotation.y = Math.PI;
        spine2Bone.add(backBadge);
    };

    // Apply live Height/Weight/Fat/Muscle/Chest/Waist/Hips morphing to real skeleton bones
    const applyMeasurements = (m) => {
        currentMeasurements = { ...currentMeasurements, ...(m || {}) };
        if (!modelRoot) return;

        const f = computeBodyMorphFactors(currentMeasurements, payload.gender);

        // Full height scaling while feet stay grounded on podium
        modelRoot.scale.setScalar(baseModelScale * f.heightScale);
        modelRoot.position.y = baseModelY * f.heightScale;

        const setBoneScale = (boneName, sx, sy, sz) => {
            const b = bones[boneName];
            const bs = baseScale[boneName];
            if (!b || !bs) return;
            b.scale.set(bs.x * sx, bs.y * sy, bs.z * sz);
        };

        // Keep head inversely scaled slightly so it never balloons or shrinks unnaturally
        setBoneScale('hips', f.hipWidth, 1.0, f.depthBoost * 0.94);
        setBoneScale('spine', f.waistWidth / f.hipWidth, 1.0, (f.depthBoost * 1.05) / (f.depthBoost * 0.94));
        setBoneScale('spine1', Math.min(1.3, (f.chestWidth / f.waistWidth) * 0.98), 1.0, 1.0);
        setBoneScale('spine2', f.shoulderWidth / Math.max(0.85, f.chestWidth / f.waistWidth), 1.0, 1.0);

        // Compensate neck & head scale so face stays crisp and natural
        const torsoX = f.hipWidth * (f.waistWidth / f.hipWidth) * Math.min(1.3, (f.chestWidth / f.waistWidth) * 0.98) * (f.shoulderWidth / Math.max(0.85, f.chestWidth / f.waistWidth));
        const headCompX = 1 / Math.max(0.75, Math.min(1.38, torsoX * 0.9));
        setBoneScale('head', headCompX, 1.0, 1 / Math.max(0.82, Math.min(1.35, f.depthBoost * 0.85)));

        // Arms & legs bulk
        setBoneScale('leftArm', 1.0, f.armBulk, f.armBulk);
        setBoneScale('rightArm', 1.0, f.armBulk, f.armBulk);
        setBoneScale('leftForeArm', 1.0, 0.92 + 0.08 * f.armBulk, 0.92 + 0.08 * f.armBulk);
        setBoneScale('rightForeArm', 1.0, 0.92 + 0.08 * f.armBulk, 0.92 + 0.08 * f.armBulk);

        setBoneScale('leftUpLeg', f.legBulk / f.hipWidth, 1.0, f.legBulk / (f.depthBoost * 0.94));
        setBoneScale('rightUpLeg', f.legBulk / f.hipWidth, 1.0, f.legBulk / (f.depthBoost * 0.94));
        setBoneScale('leftLeg', 0.94 + 0.06 * f.legBulk, 1.0, 0.94 + 0.06 * f.legBulk);
        setBoneScale('rightLeg', 0.94 + 0.06 * f.legBulk, 1.0, 0.94 + 0.06 * f.legBulk);
    };

    const loader = new GLTFLoader();
    loader.load(
        modelUrl,
        (gltf) => {
            if (disposed) return;

            modelRoot = gltf.scene;

            // Recolor clothing meshes cleanly into Volt Gym Obsidian + Status Accent
            modelRoot.traverse((node) => {
                if (!node.isMesh) return;
                node.castShadow = true;
                node.receiveShadow = true;

                const name = (node.name || '').toLowerCase();
                const mats = Array.isArray(node.material) ? node.material : [node.material];

                mats.forEach((mat) => {
                    if (!mat || !mat.isMeshStandardMaterial) return;
                    const matName = (mat.name || '').toLowerCase();

                    if (matName.includes('outfit_top') || name.includes('outfit_top')) {
                        // Obsidian black athletic compression tee with subtle status sheen
                        mat.color = new THREE.Color('#1A1A20');
                        mat.emissive = new THREE.Color(accent);
                        mat.emissiveIntensity = 0.08;
                        mat.roughness = 0.62;
                        mat.metalness = 0.14;
                    } else if (matName.includes('outfit_bottom') || name.includes('outfit_bottom')) {
                        mat.color = new THREE.Color('#111115');
                        mat.roughness = 0.68;
                    } else if (matName.includes('outfit_footwear') || name.includes('outfit_footwear')) {
                        mat.color = new THREE.Color('#18181D');
                        mat.emissive = new THREE.Color(accent);
                        mat.emissiveIntensity = 0.12;
                    } else if (matName.includes('headwear') || name.includes('headwear')) {
                        mat.color = new THREE.Color('#141418');
                    }
                });
            });

            // Normalize base model height to ~1.78m and plant feet solidly at y = 0
            const box = new THREE.Box3().setFromObject(modelRoot);
            const size = box.getSize(new THREE.Vector3());
            const targetH = isFemale ? 1.66 : 1.78;
            baseModelScale = size.y > 0.01 ? targetH / size.y : 1;
            modelRoot.scale.setScalar(baseModelScale);

            const scaledBox = new THREE.Box3().setFromObject(modelRoot);
            baseModelY = -scaledBox.min.y;
            modelRoot.position.y = baseModelY;

            scene.add(modelRoot);

            // Cache bones + rest rotations/scales
            const boneNames = [
                'hips', 'spine', 'spine1', 'spine2', 'neck', 'head',
                'leftShoulder', 'leftArm', 'leftForeArm',
                'rightShoulder', 'rightArm', 'rightForeArm',
                'leftUpLeg', 'leftLeg', 'rightUpLeg', 'rightLeg',
            ];
            boneNames.forEach((bn) => {
                const b = findBone(modelRoot, bn);
                if (b) {
                    bones[bn] = b;
                    baseRot[bn] = b.rotation.clone();
                    baseScale[bn] = b.scale.clone();
                }
            });

            // Setup built-in animation clip if present (e.g., Mixamo Michelle)
            if (gltf.animations && gltf.animations.length > 0) {
                mixer = new THREE.AnimationMixer(modelRoot);
                const preferred = gltf.animations.find((a) => !/tpose/i.test(a.name)) || gltf.animations[0];
                danceAction = mixer.clipAction(preferred);
            }

            // Apply initial body measurements right away!
            applyMeasurements(currentMeasurements);

            // Load real Volt Gym logo image and mount chest/back badges onto Spine2
            const logoImg = new Image();
            logoImg.crossOrigin = 'anonymous';
            attachVoltLogos(bones.spine2, null);
            if (payload.logoUrl) {
                logoImg.onload = () => {
                    if (!disposed && bones.spine2) {
                        attachVoltLogos(bones.spine2, logoImg);
                    }
                };
                logoImg.src = payload.logoUrl;
            }

            if (typeof options.onLoaded === 'function') options.onLoaded();
        },
        undefined,
        () => {
            if (typeof options.onFallback === 'function') options.onFallback();
        },
    );

    // Camera transition presets
    const setCameraPreset = (preset) => {
        controls.autoRotate = false;
        if (preset === 'front') {
            targetCamPos = new THREE.Vector3(0, 1.15, 3.2);
        } else if (preset === 'back') {
            targetCamPos = new THREE.Vector3(0, 1.15, -3.2);
        } else {
            targetCamPos = new THREE.Vector3(1.35, 1.4, 3.05);
        }
    };

    const setPose = (pose) => {
        activePose = ['idle', 'wave', 'flex'].includes(pose) ? pose : 'idle';
        if (mixer && danceAction) {
            if (activePose === 'flex' && isFemale) {
                danceAction.reset().play();
            } else {
                danceAction.stop();
            }
        }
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

    // Smooth animation loop
    const clock = new THREE.Clock();
    const lerp = THREE.MathUtils.lerp;

    const animate = () => {
        if (disposed) return;
        rafId = requestAnimationFrame(animate);
        const dt = clock.getDelta();
        const t = clock.getElapsedTime();

        if (targetCamPos) {
            camera.position.lerp(targetCamPos, 0.085);
            if (camera.position.distanceTo(targetCamPos) < 0.03) {
                targetCamPos = null;
            }
        }

        // Podium glow pulse
        outerTickRing.rotation.z = t * 0.35;
        glowRing.material.emissiveIntensity = 1.55 + Math.sin(t * 2.2) * 0.35;

        if (mixer && activePose === 'flex' && isFemale) {
            mixer.update(dt);
        } else if (modelRoot && bones.spine) {
            const breathe = Math.sin(t * 1.9);

            // Subtle realistic breathing
            if (baseRot.spine1) {
                bones.spine1.rotation.x = baseRot.spine1.x + breathe * 0.02;
            }
            if (baseRot.head) {
                bones.head.rotation.y = baseRot.head.y + Math.sin(t * 0.55) * 0.06;
                bones.head.rotation.x = baseRot.head.x + Math.sin(t * 0.8) * 0.02;
            }

            if (bones.leftArm && baseRot.leftArm && bones.rightArm && baseRot.rightArm) {
                const lBase = baseRot.leftArm;
                const rBase = baseRot.rightArm;
                const lFore = baseRot.leftForeArm;
                const rFore = baseRot.rightForeArm;

                if (activePose === 'wave') {
                    // Relax left arm, gently raise right arm & wave forearm
                    bones.leftArm.rotation.x = lerp(bones.leftArm.rotation.x, lBase.x + (isFemale ? 0.72 : 0.14), 0.08);
                    bones.rightArm.rotation.x = lerp(bones.rightArm.rotation.x, rBase.x + (isFemale ? -0.95 : -1.25), 0.08);
                    bones.rightArm.rotation.z = lerp(bones.rightArm.rotation.z, rBase.z + (isFemale ? 0.3 : -0.35), 0.08);
                    if (bones.rightForeArm && rFore) {
                        bones.rightForeArm.rotation.z = rFore.z + Math.sin(t * 6.0) * 0.25;
                    }
                } else if (activePose === 'flex') {
                    // Power athletic stance (male curls forearms, female plays built-in dynamic clip)
                    bones.leftArm.rotation.x = lerp(bones.leftArm.rotation.x, lBase.x - 0.55, 0.08);
                    bones.rightArm.rotation.x = lerp(bones.rightArm.rotation.x, rBase.x - 0.55, 0.08);
                    if (bones.leftForeArm && lFore) {
                        bones.leftForeArm.rotation.x = lerp(bones.leftForeArm.rotation.x, lFore.x - 0.9 + Math.sin(t * 2.4) * 0.07, 0.1);
                    }
                    if (bones.rightForeArm && rFore) {
                        bones.rightForeArm.rotation.x = lerp(bones.rightForeArm.rotation.x, rFore.x - 0.9 + Math.sin(t * 2.4) * 0.07, 0.1);
                    }
                } else {
                    // Natural relaxed athletic stance keeping rest orientation intact
                    const relaxArm = isFemale ? 0.85 : 0.14;
                    bones.leftArm.rotation.x = lerp(bones.leftArm.rotation.x, lBase.x + relaxArm + breathe * 0.015, 0.07);
                    bones.rightArm.rotation.x = lerp(bones.rightArm.rotation.x, rBase.x + relaxArm - breathe * 0.015, 0.07);
                    bones.leftArm.rotation.z = lerp(bones.leftArm.rotation.z, lBase.z, 0.07);
                    bones.rightArm.rotation.z = lerp(bones.rightArm.rotation.z, rBase.z, 0.07);
                    if (bones.leftForeArm && lFore) {
                        bones.leftForeArm.rotation.x = lerp(bones.leftForeArm.rotation.x, lFore.x, 0.08);
                        bones.leftForeArm.rotation.z = lerp(bones.leftForeArm.rotation.z, lFore.z, 0.08);
                    }
                    if (bones.rightForeArm && rFore) {
                        bones.rightForeArm.rotation.x = lerp(bones.rightForeArm.rotation.x, rFore.x, 0.08);
                        bones.rightForeArm.rotation.z = lerp(bones.rightForeArm.rotation.z, rFore.z, 0.08);
                    }
                }
            }
        }

        controls.update();
        renderer.render(scene, camera);
    };

    animate();

    const ro = new ResizeObserver((entries) => {
        for (const entry of entries) {
            const w = entry.contentRect.width;
            const h = entry.contentRect.height;
            if (w > 10 && h > 10) {
                camera.aspect = w / h;
                camera.updateProjectionMatrix();
                renderer.setSize(w, h);
            }
        }
    });
    ro.observe(container);

    return {
        setPose,
        setCameraPreset,
        setAutoRotate,
        updateMeasurements: applyMeasurements,
        takeSnapshot,
        dispose() {
            disposed = true;
            if (rafId !== null) cancelAnimationFrame(rafId);
            ro.disconnect();
            controls.dispose();
            if (logoTex) logoTex.dispose();
            renderer.dispose();
            if (renderer.domElement.parentNode === container) {
                container.removeChild(renderer.domElement);
            }
        },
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
