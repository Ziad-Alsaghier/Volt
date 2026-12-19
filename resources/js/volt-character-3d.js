import * as THREE from 'three';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';

/**
 * Generates a high-resolution CanvasTexture for the Volt Gym jersey/tank
 * featuring the real Volt Gym logo on the chest and back + dynamic role/status label.
 */
function buildVoltJerseyTexture({
    logoImg,
    baseColor = '#141418',
    accentColor = '#E01B1B',
    secondaryColor = '#FF3B30',
    backLabel = 'VOLT MEMBER',
    kitVariant = 'member',
    isFemale = false,
}) {
    const canvas = document.createElement('canvas');
    canvas.width = 1024;
    canvas.height = 1024;
    const ctx = canvas.getContext('2d');

    // Athletic knit base
    const grad = ctx.createLinearGradient(0, 0, 0, 1024);
    grad.addColorStop(0, '#1D1D24');
    grad.addColorStop(0.5, baseColor);
    grad.addColorStop(1, '#0C0C10');
    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, 1024, 1024);

    // Subtle hexagonal/mesh micro-weave pattern
    ctx.strokeStyle = 'rgba(255,255,255,0.035)';
    ctx.lineWidth = 1;
    for (let y = 0; y < 1024; y += 24) {
        ctx.beginPath();
        ctx.moveTo(0, y);
        ctx.lineTo(1024, y);
        ctx.stroke();
    }
    for (let x = 0; x < 1024; x += 24) {
        ctx.beginPath();
        ctx.moveTo(x, 0);
        ctx.lineTo(x, 1024);
        ctx.stroke();
    }

    // Dynamic diagonal athletic racing panels
    ctx.fillStyle = accentColor;
    ctx.globalAlpha = kitVariant === 'staff' ? 0.92 : 0.85;
    // Left flank stripe
    ctx.beginPath();
    ctx.moveTo(0, 220);
    ctx.lineTo(70, 340);
    ctx.lineTo(48, 1024);
    ctx.lineTo(0, 1024);
    ctx.closePath();
    ctx.fill();
    // Right flank stripe
    ctx.beginPath();
    ctx.moveTo(1024, 220);
    ctx.lineTo(954, 340);
    ctx.lineTo(976, 1024);
    ctx.lineTo(1024, 1024);
    ctx.closePath();
    ctx.fill();
    // Collar accent
    ctx.fillRect(0, 0, 1024, 36);
    ctx.globalAlpha = 1;

    // Fine bright neon trim lines
    ctx.fillStyle = secondaryColor;
    ctx.fillRect(0, 36, 1024, 6);

    // Helper: rounded logo badge renderer
    const drawLogoPanel = (cx, cy, size, showText) => {
        ctx.save();
        // Outer glow ring
        ctx.shadowColor = accentColor;
        ctx.shadowBlur = 22;
        ctx.fillStyle = '#09090B';
        ctx.beginPath();
        ctx.roundRect(cx - size / 2 - 12, cy - size / 2 - 12, size + 24, size + 24, 28);
        ctx.fill();
        ctx.shadowBlur = 0;

        ctx.strokeStyle = accentColor;
        ctx.lineWidth = 6;
        ctx.stroke();

        // Clip inside rounded rect for actual Volt Gym logo image
        ctx.beginPath();
        ctx.roundRect(cx - size / 2, cy - size / 2, size, size, 20);
        ctx.clip();

        if (logoImg && logoImg.complete && logoImg.naturalWidth > 0) {
            ctx.drawImage(logoImg, cx - size / 2, cy - size / 2, size, size);
        } else {
            // Crisp fallback lightning V emblem
            ctx.fillStyle = '#0D0D10';
            ctx.fillRect(cx - size / 2, cy - size / 2, size, size);
            ctx.fillStyle = accentColor;
            ctx.beginPath();
            ctx.moveTo(cx + size * 0.08, cy - size * 0.38);
            ctx.lineTo(cx - size * 0.22, cy + size * 0.04);
            ctx.lineTo(cx + size * 0.02, cy + size * 0.04);
            ctx.lineTo(cx - size * 0.1, cy + size * 0.38);
            ctx.lineTo(cx + size * 0.24, cy - size * 0.06);
            ctx.lineTo(cx, cy - size * 0.06);
            ctx.closePath();
            ctx.fill();
        }
        ctx.restore();

        if (showText) {
            ctx.save();
            ctx.textAlign = 'center';
            ctx.fillStyle = '#FFFFFF';
            ctx.font = '900 44px "Barlow Condensed", "Inter", sans-serif';
            ctx.fillText('VOLT GYM', cx, cy + size / 2 + 56);
            ctx.fillStyle = secondaryColor;
            ctx.font = '800 28px "Barlow Condensed", "Inter", sans-serif';
            ctx.fillText(backLabel, cx, cy + size / 2 + 94);
            ctx.restore();
        }
    };

    // Chest (front = left-center UV area ~ x=512 on front plane)
    drawLogoPanel(512, isFemale ? 390 : 370, 260, true);

    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    texture.anisotropy = 4;
    texture.needsUpdate = true;
    return texture;
}

/**
 * Generates a crisp circular Volt Gym logo texture for the illuminated podium floor & chest decal.
 */
function buildVoltBadgeTexture(logoImg, accentColor = '#E01B1B', label = 'VOLT GYM') {
    const canvas = document.createElement('canvas');
    canvas.width = 512;
    canvas.height = 512;
    const ctx = canvas.getContext('2d');

    ctx.fillStyle = '#09090C';
    ctx.fillRect(0, 0, 512, 512);

    ctx.strokeStyle = accentColor;
    ctx.lineWidth = 10;
    ctx.strokeRect(20, 20, 472, 472);

    if (logoImg && logoImg.complete && logoImg.naturalWidth > 0) {
        ctx.save();
        ctx.beginPath();
        ctx.roundRect(76, 54, 360, 310, 24);
        ctx.clip();
        ctx.drawImage(logoImg, 76, 54, 360, 310);
        ctx.restore();
    } else {
        ctx.fillStyle = accentColor;
        ctx.font = '900 110px "Barlow Condensed", sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText('VOLT', 256, 250);
    }

    ctx.textAlign = 'center';
    ctx.fillStyle = '#FFFFFF';
    ctx.font = '900 42px "Barlow Condensed", sans-serif';
    ctx.fillText(label.slice(0, 18), 256, 434);

    const tex = new THREE.CanvasTexture(canvas);
    tex.colorSpace = THREE.SRGBColorSpace;
    tex.anisotropy = 4;
    return tex;
}

/**
 * Builds the athletic stylized-realistic full-body Volt Gym character (Male or Female)
 * with articulated shoulder/elbow/wrist/hip/knee pivots for smooth animations.
 */
function createProceduralCharacter(payload, logoImg) {
    const isFemale = payload.gender === 'female';
    const accent = payload.accentHex || '#E01B1B';
    const secondary = payload.secondaryHex || '#FF3B30';
    const kitVariant = payload.kitVariant || 'member';
    const backLabel = payload.backLabel || (isFemale ? 'VOLT ATHLETE' : 'VOLT MEMBER');

    const root = new THREE.Group();
    const bodyRoot = new THREE.Group();
    root.add(bodyRoot);

    // Materials
    const skinMat = new THREE.MeshStandardMaterial({
        color: isFemale ? '#DFAC8E' : '#C99171',
        roughness: 0.48,
        metalness: 0.04,
    });

    const hairMat = new THREE.MeshStandardMaterial({
        color: isFemale ? '#1E1512' : '#181414',
        roughness: 0.55,
        metalness: 0.08,
    });

    const jerseyTex = buildVoltJerseyTexture({
        logoImg,
        baseColor: kitVariant === 'trainer' ? '#121822' : '#131317',
        accentColor: accent,
        secondaryColor: secondary,
        backLabel,
        kitVariant,
        isFemale,
    });

    const backBadgeTex = buildVoltBadgeTexture(logoImg, accent, backLabel);
    const chestBadgeTex = buildVoltBadgeTexture(logoImg, accent, 'VOLT GYM');

    const jerseyMat = new THREE.MeshStandardMaterial({
        map: jerseyTex,
        roughness: 0.52,
        metalness: 0.14,
    });

    const badgeMat = new THREE.MeshStandardMaterial({
        map: chestBadgeTex,
        roughness: 0.35,
        metalness: 0.12,
        emissive: new THREE.Color(accent),
        emissiveIntensity: 0.14,
    });

    const backBadgeMat = new THREE.MeshStandardMaterial({
        map: backBadgeTex,
        roughness: 0.35,
        metalness: 0.12,
        emissive: new THREE.Color(accent),
        emissiveIntensity: 0.18,
    });

    const bottomMat = new THREE.MeshStandardMaterial({
        color: '#111116',
        roughness: 0.55,
        metalness: 0.12,
    });

    const accentMat = new THREE.MeshStandardMaterial({
        color: accent,
        emissive: new THREE.Color(accent),
        emissiveIntensity: 0.45,
        roughness: 0.25,
        metalness: 0.5,
    });

    const gloveMat = new THREE.MeshStandardMaterial({
        color: '#17171C',
        roughness: 0.6,
        metalness: 0.15,
    });

    const shoeMat = new THREE.MeshStandardMaterial({
        color: '#18181D',
        roughness: 0.4,
        metalness: 0.2,
    });

    const soleMat = new THREE.MeshStandardMaterial({
        color: secondary,
        emissive: new THREE.Color(accent),
        emissiveIntensity: 0.6,
        roughness: 0.3,
    });

    const castAll = (mesh) => {
        mesh.castShadow = true;
        mesh.receiveShadow = true;
        return mesh;
    };

    // Proportions
    const hipY = isFemale ? 0.96 : 0.98;
    const torsoH = isFemale ? 0.49 : 0.54;
    const shoulderW = isFemale ? 0.215 : 0.275;
    const waistW = isFemale ? 0.125 : 0.165;
    const chestW = isFemale ? 0.185 : 0.235;
    const hipW = isFemale ? 0.18 : 0.165;

    // ─── PELVIS / HIPS ──────────────────────────────────────────────────
    const pelvis = castAll(new THREE.Mesh(
        new THREE.CylinderGeometry(waistW * 1.02, hipW * 1.02, 0.2, 24),
        bottomMat,
    ));
    pelvis.position.y = hipY;
    pelvis.scale.set(1, 1, isFemale ? 0.78 : 0.72);
    bodyRoot.add(pelvis);

    // Waistband glow belt
    const belt = castAll(new THREE.Mesh(
        new THREE.TorusGeometry(waistW * 1.02, 0.015, 10, 32),
        accentMat,
    ));
    belt.rotation.x = Math.PI / 2;
    belt.position.y = hipY + 0.095;
    belt.scale.set(1, isFemale ? 0.78 : 0.72, 1);
    bodyRoot.add(belt);

    // ─── TORSO PIVOT (BREATHING & FLEX) ─────────────────────────────────
    const torsoPivot = new THREE.Group();
    torsoPivot.position.y = hipY + 0.09;
    bodyRoot.add(torsoPivot);

    // Lower abdomen / core
    const absMesh = castAll(new THREE.Mesh(
        new THREE.CylinderGeometry(chestW * 0.88, waistW * 1.0, torsoH * 0.52, 28),
        jerseyMat,
    ));
    absMesh.position.y = torsoH * 0.26;
    absMesh.scale.set(1, 1, isFemale ? 0.7 : 0.68);
    torsoPivot.add(absMesh);

    // Upper chest (V-taper for male, athletic sculpted bust/chest for female)
    const chestMesh = castAll(new THREE.Mesh(
        new THREE.CylinderGeometry(shoulderW * 0.88, chestW * 0.88, torsoH * 0.56, 28),
        jerseyMat,
    ));
    chestMesh.position.y = torsoH * 0.72;
    chestMesh.scale.set(1, 1, isFemale ? 0.72 : 0.72);
    torsoPivot.add(chestMesh);

    // Sculpted chest contour
    if (isFemale) {
        const bustGeo = new THREE.SphereGeometry(0.082, 20, 16);
        const bustL = castAll(new THREE.Mesh(bustGeo, jerseyMat));
        bustL.position.set(-0.068, torsoH * 0.72, 0.095);
        bustL.scale.set(1.0, 0.9, 0.78);
        const bustR = bustL.clone();
        bustR.position.x = 0.068;
        torsoPivot.add(bustL, bustR);
    } else {
        const pecGeo = new THREE.BoxGeometry(0.16, 0.12, 0.08);
        const pecL = castAll(new THREE.Mesh(pecGeo, jerseyMat));
        pecL.position.set(-0.088, torsoH * 0.76, 0.125);
        pecL.rotation.y = 0.12;
        const pecR = pecL.clone();
        pecR.position.x = 0.088;
        pecR.rotation.y = -0.12;
        torsoPivot.add(pecL, pecR);
    }

    // Crisp Volt Gym FRONT logo plate on chest
    const chestPlate = new THREE.Mesh(
        new THREE.PlaneGeometry(isFemale ? 0.16 : 0.21, isFemale ? 0.16 : 0.21),
        badgeMat,
    );
    chestPlate.position.set(0, torsoH * 0.71, isFemale ? 0.168 : 0.172);
    torsoPivot.add(chestPlate);

    // Crisp Volt Gym BACK emblem plate (visible in Back camera view!)
    const backPlate = new THREE.Mesh(
        new THREE.PlaneGeometry(isFemale ? 0.21 : 0.27, isFemale ? 0.21 : 0.27),
        backBadgeMat,
    );
    backPlate.position.set(0, torsoH * 0.7, -(isFemale ? 0.156 : 0.168));
    backPlate.rotation.y = Math.PI;
    torsoPivot.add(backPlate);

    // Shoulders accent trim rings
    const collar = castAll(new THREE.Mesh(
        new THREE.TorusGeometry(0.085, 0.014, 12, 24),
        accentMat,
    ));
    collar.rotation.x = Math.PI / 2;
    collar.position.y = torsoH * 0.99;
    torsoPivot.add(collar);

    // ─── NECK & HEAD ────────────────────────────────────────────────────
    const headPivot = new THREE.Group();
    headPivot.position.y = torsoH + 0.02;
    torsoPivot.add(headPivot);

    const neck = castAll(new THREE.Mesh(
        new THREE.CylinderGeometry(isFemale ? 0.05 : 0.062, isFemale ? 0.058 : 0.072, 0.11, 18),
        skinMat,
    ));
    neck.position.y = 0.05;
    headPivot.add(neck);

    const head = castAll(new THREE.Mesh(
        new THREE.SphereGeometry(isFemale ? 0.118 : 0.126, 28, 24),
        skinMat,
    ));
    head.position.y = 0.19;
    head.scale.set(0.92, 1.08, 0.98);
    headPivot.add(head);

    // Subtle athletic jaw / chin
    const jaw = castAll(new THREE.Mesh(
        new THREE.SphereGeometry(isFemale ? 0.08 : 0.09, 20, 16),
        skinMat,
    ));
    jaw.position.set(0, 0.132, 0.032);
    jaw.scale.set(isFemale ? 0.85 : 0.98, 0.72, 0.82);
    headPivot.add(jaw);

    // Eyes
    const eyeMat = new THREE.MeshStandardMaterial({ color: '#111115', roughness: 0.1, metalness: 0.2 });
    const eyeWhiteMat = new THREE.MeshStandardMaterial({ color: '#F5F5F6', roughness: 0.2 });
    [-0.038, 0.038].forEach((ex) => {
        const white = new THREE.Mesh(new THREE.SphereGeometry(0.016, 12, 12), eyeWhiteMat);
        white.position.set(ex, 0.205, 0.105);
        white.scale.set(1.15, 0.75, 0.6);
        headPivot.add(white);

        const pupil = new THREE.Mesh(new THREE.SphereGeometry(0.009, 10, 10), eyeMat);
        pupil.position.set(ex, 0.205, 0.116);
        headPivot.add(pupil);

        // Eyebrow
        const brow = new THREE.Mesh(
            new THREE.BoxGeometry(0.038, 0.009, 0.014),
            hairMat,
        );
        brow.position.set(ex, 0.23, 0.106);
        brow.rotation.z = ex < 0 ? 0.08 : -0.08;
        headPivot.add(brow);
    });

    // Nose
    const nose = new THREE.Mesh(new THREE.ConeGeometry(0.015, 0.044, 10), skinMat);
    nose.position.set(0, 0.18, 0.125);
    nose.rotation.x = 0.2;
    headPivot.add(nose);

    // Hair (Male athletic fade vs Female sleek high ponytail + Volt headband!)
    const hairCap = castAll(new THREE.Mesh(
        new THREE.SphereGeometry(isFemale ? 0.124 : 0.131, 24, 20, 0, Math.PI * 2, 0, Math.PI * 0.58),
        hairMat,
    ));
    hairCap.position.y = 0.205;
    hairCap.scale.set(0.95, 1.08, 1.01);
    hairCap.rotation.x = -0.14;
    headPivot.add(hairCap);

    // Volt athletic headband
    const headband = castAll(new THREE.Mesh(
        new THREE.TorusGeometry(isFemale ? 0.116 : 0.123, 0.011, 10, 32),
        accentMat,
    ));
    headband.rotation.x = Math.PI / 2 - 0.14;
    headband.position.y = 0.235;
    headband.scale.set(0.94, 1.0, 1);
    headPivot.add(headband);

    let ponytailPivot = null;
    if (isFemale) {
        ponytailPivot = new THREE.Group();
        ponytailPivot.position.set(0, 0.255, -0.11);
        const knot = castAll(new THREE.Mesh(new THREE.SphereGeometry(0.036, 16, 12), accentMat));
        ponytailPivot.add(knot);
        const tail = castAll(new THREE.Mesh(new THREE.CapsuleGeometry(0.035, 0.18, 10, 16), hairMat));
        tail.position.set(0, -0.11, -0.055);
        tail.rotation.x = 0.48;
        ponytailPivot.add(tail);
        headPivot.add(ponytailPivot);
    }

    // ─── ARMS + GLOVED HANDS + OPTIONAL DUMBBELLS ───────────────────────
    const buildArm = (side) => {
        const s = side; // -1 left, +1 right
        const shoulderPivot = new THREE.Group();
        shoulderPivot.position.set(s * (shoulderW + 0.018), torsoH * 0.88, 0);
        torsoPivot.add(shoulderPivot);

        // Deltoid cap (sleeve for male, sculpted shoulder for female tank)
        const delt = castAll(new THREE.Mesh(
            new THREE.SphereGeometry(isFemale ? 0.058 : 0.075, 18, 16),
            isFemale ? skinMat : jerseyMat,
        ));
        shoulderPivot.add(delt);

        // Upper arm
        const upperArm = castAll(new THREE.Mesh(
            new THREE.CapsuleGeometry(isFemale ? 0.042 : 0.055, isFemale ? 0.21 : 0.23, 10, 16),
            skinMat,
        ));
        upperArm.position.y = -0.15;
        shoulderPivot.add(upperArm);

        // Athletic sleeve cuff (male)
        if (!isFemale) {
            const cuff = castAll(new THREE.Mesh(
                new THREE.CylinderGeometry(0.064, 0.06, 0.08, 16),
                accentMat,
            ));
            cuff.position.y = -0.07;
            shoulderPivot.add(cuff);
        }

        const elbowPivot = new THREE.Group();
        elbowPivot.position.y = -0.29;
        shoulderPivot.add(elbowPivot);

        const forearm = castAll(new THREE.Mesh(
            new THREE.CapsuleGeometry(isFemale ? 0.034 : 0.044, 0.2, 10, 16),
            skinMat,
        ));
        forearm.position.y = -0.13;
        elbowPivot.add(forearm);

        // Wrist wrap
        const wrist = castAll(new THREE.Mesh(
            new THREE.CylinderGeometry(isFemale ? 0.036 : 0.044, isFemale ? 0.034 : 0.042, 0.05, 14),
            accentMat,
        ));
        wrist.position.y = -0.23;
        elbowPivot.add(wrist);

        // Gloved hand
        const hand = castAll(new THREE.Mesh(
            new THREE.SphereGeometry(isFemale ? 0.042 : 0.05, 14, 12),
            gloveMat,
        ));
        hand.position.y = -0.285;
        hand.scale.set(0.95, 1.1, 0.78);
        elbowPivot.add(hand);

        // Sleek Volt Hex Dumbbell (shown during Flex/Lift pose)
        const dumbbell = new THREE.Group();
        dumbbell.position.set(0, -0.29, 0.02);
        dumbbell.rotation.z = Math.PI / 2;
        const bar = new THREE.Mesh(new THREE.CylinderGeometry(0.015, 0.015, 0.24, 12), new THREE.MeshStandardMaterial({ color: '#A1A1AA', metalness: 0.88, roughness: 0.2 }));
        const plateGeo = new THREE.CylinderGeometry(0.068, 0.068, 0.042, 6);
        const plateL = castAll(new THREE.Mesh(plateGeo, new THREE.MeshStandardMaterial({ color: '#18181B', metalness: 0.5, roughness: 0.35 })));
        plateL.position.y = -0.11;
        const plateR = plateL.clone();
        plateR.position.y = 0.11;
        const ringL = new THREE.Mesh(new THREE.TorusGeometry(0.046, 0.006, 8, 6), accentMat);
        ringL.rotation.x = Math.PI / 2;
        ringL.position.y = -0.132;
        const ringR = ringL.clone();
        ringR.position.y = 0.132;
        dumbbell.add(bar, plateL, plateR, ringL, ringR);
        dumbbell.visible = false;
        elbowPivot.add(dumbbell);

        return { shoulderPivot, elbowPivot, dumbbell };
    };

    const leftArm = buildArm(-1);
    const rightArm = buildArm(1);

    // ─── LEGS & VOLT SNEAKERS ───────────────────────────────────────────
    const buildLeg = (side) => {
        const s = side;
        const hipPivot = new THREE.Group();
        hipPivot.position.set(s * (isFemale ? 0.095 : 0.098), hipY - 0.05, 0);
        bodyRoot.add(hipPivot);

        // Thigh (leggings for female, athletic shorts + skin/compression for male)
        const thigh = castAll(new THREE.Mesh(
            new THREE.CapsuleGeometry(isFemale ? 0.069 : 0.074, 0.34, 10, 18),
            bottomMat,
        ));
        thigh.position.y = -0.22;
        hipPivot.add(thigh);

        // Racing side stripe
        const stripe = castAll(new THREE.Mesh(
            new THREE.BoxGeometry(0.014, 0.38, 0.025),
            accentMat,
        ));
        stripe.position.set(s * (isFemale ? 0.069 : 0.074), -0.22, 0);
        hipPivot.add(stripe);

        const kneePivot = new THREE.Group();
        kneePivot.position.y = -0.45;
        hipPivot.add(kneePivot);

        // Calf (full leggings for female, bare athletic calf + sock for male)
        const calf = castAll(new THREE.Mesh(
            new THREE.CapsuleGeometry(isFemale ? 0.052 : 0.055, 0.32, 10, 16),
            isFemale ? bottomMat : skinMat,
        ));
        calf.position.y = -0.2;
        kneePivot.add(calf);

        if (isFemale) {
            const calfStripe = castAll(new THREE.Mesh(
                new THREE.BoxGeometry(0.011, 0.32, 0.022),
                accentMat,
            ));
            calfStripe.position.set(s * 0.052, -0.2, 0);
            kneePivot.add(calfStripe);
        } else {
            const sock = castAll(new THREE.Mesh(
                new THREE.CylinderGeometry(0.054, 0.05, 0.14, 16),
                new THREE.MeshStandardMaterial({ color: '#1F1F24', roughness: 0.7 }),
            ));
            sock.position.y = -0.34;
            kneePivot.add(sock);
        }

        // Athletic Volt Sneaker
        const footGroup = new THREE.Group();
        footGroup.position.set(0, -0.425, 0.055);
        const upper = castAll(new THREE.Mesh(
            new THREE.BoxGeometry(0.105, 0.075, 0.23),
            shoeMat,
        ));
        upper.position.y = 0.025;
        const sole = castAll(new THREE.Mesh(
            new THREE.BoxGeometry(0.114, 0.028, 0.245),
            soleMat,
        ));
        sole.position.y = -0.022;
        footGroup.add(upper, sole);
        kneePivot.add(footGroup);

        return { hipPivot, kneePivot };
    };

    const leftLeg = buildLeg(-1);
    const rightLeg = buildLeg(1);

    // ─── GLOWING OBSIDIAN PODIUM ────────────────────────────────────────
    const podiumGroup = new THREE.Group();
    const baseDisc = new THREE.Mesh(
        new THREE.CylinderGeometry(0.86, 0.96, 0.08, 48),
        new THREE.MeshStandardMaterial({ color: '#141418', roughness: 0.28, metalness: 0.7 }),
    );
    baseDisc.position.y = -0.04;
    baseDisc.receiveShadow = true;
    podiumGroup.add(baseDisc);

    const glowRing = new THREE.Mesh(
        new THREE.TorusGeometry(0.87, 0.022, 16, 64),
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
        new THREE.TorusGeometry(1.06, 0.009, 12, 64),
        new THREE.MeshStandardMaterial({
            color: secondary,
            emissive: new THREE.Color(secondary),
            emissiveIntensity: 0.85,
            transparent: true,
            opacity: 0.65,
        }),
    );
    outerTickRing.rotation.x = Math.PI / 2;
    outerTickRing.position.y = 0.002;
    podiumGroup.add(outerTickRing);

    // Subtle ground grid logo disc under feet
    const floorLogoMat = new THREE.MeshBasicMaterial({
        map: chestBadgeTex,
        transparent: true,
        opacity: 0.2,
    });
    const floorLogo = new THREE.Mesh(new THREE.CircleGeometry(0.46, 36), floorLogoMat);
    floorLogo.rotation.x = -Math.PI / 2;
    floorLogo.position.y = 0.003;
    podiumGroup.add(floorLogo);

    root.add(podiumGroup);

    // Ground character neatly on top of podium (y = 0)
    bodyRoot.position.y = 0.02;

    return {
        root,
        podiumGroup,
        glowRing,
        outerTickRing,
        rigs: {
            bodyRoot,
            torsoPivot,
            headPivot,
            ponytailPivot,
            leftArm,
            rightArm,
            leftLeg,
            rightLeg,
        },
        dispose() {
            jerseyTex.dispose();
            backBadgeTex.dispose();
            chestBadgeTex.dispose();
        },
    };
}

/**
 * Mounts an interactive Three.js Volt 3D Character viewport inside any DOM element.
 */
export function mountVoltCharacter3D(container, payload, options = {}) {
    if (!container) return null;

    const width = container.clientWidth || 400;
    const height = container.clientHeight || 460;
    const interactive = options.interactive !== false;
    const accent = payload.accentHex || '#E01B1B';

    const scene = new THREE.Scene();

    const camera = new THREE.PerspectiveCamera(34, width / height, 0.1, 40);
    camera.position.set(0.35, 1.38, 3.65);

    const renderer = new THREE.WebGLRenderer({
        antialias: true,
        alpha: true,
        preserveDrawingBuffer: true,
        powerPreference: 'high-performance',
    });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.setSize(width, height);
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.15;

    container.innerHTML = '';
    container.appendChild(renderer.domElement);

    const controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.06;
    controls.target.set(0, 0.96, 0);
    controls.minDistance = 1.85;
    controls.maxDistance = 5.4;
    controls.maxPolarAngle = Math.PI * 0.51;
    controls.minPolarAngle = Math.PI * 0.16;
    controls.enablePan = false;
    controls.enabled = interactive;
    controls.autoRotate = Boolean(options.autoRotate);
    controls.autoRotateSpeed = 1.35;

    // ─── Studio Lighting Rig ─────────────────────────────────────────
    const hemi = new THREE.HemisphereLight('#FFFFFF', '#18181B', 0.95);
    scene.add(hemi);

    const keyLight = new THREE.DirectionalLight('#FFFFFF', 2.0);
    keyLight.position.set(2.5, 4.2, 3.2);
    keyLight.castShadow = true;
    keyLight.shadow.mapSize.width = 1024;
    keyLight.shadow.mapSize.height = 1024;
    keyLight.shadow.bias = -0.0005;
    scene.add(keyLight);

    const fillLight = new THREE.DirectionalLight('#DCE8FF', 0.8);
    fillLight.position.set(-2.6, 2.2, 2.0);
    scene.add(fillLight);

    const rimLight = new THREE.PointLight(new THREE.Color(accent), 6.0, 9);
    rimLight.position.set(0, 1.9, -2.1);
    scene.add(rimLight);

    const underGlow = new THREE.PointLight(new THREE.Color(accent), 2.8, 3.5);
    underGlow.position.set(0, 0.25, 0.5);
    scene.add(underGlow);

    // Load actual Volt Gym logo image first, rebuild textures cleanly once loaded
    const logoImg = new Image();
    logoImg.crossOrigin = 'anonymous';
    let currentChar = null;
    let activePose = options.pose || 'idle';
    let targetCamPos = null;
    let disposed = false;
    let rafId = null;

    const buildSceneCharacter = (img) => {
        if (disposed) return;
        if (currentChar) {
            scene.remove(currentChar.root);
            currentChar.dispose();
        }
        currentChar = createProceduralCharacter(payload, img);
        scene.add(currentChar.root);
    };

    // Build immediately with fallback emblem, then upgrade with real logo image
    buildSceneCharacter(null);

    if (payload.logoUrl) {
        logoImg.onload = () => {
            if (!disposed) {
                buildSceneCharacter(logoImg);
            }
        };
        logoImg.src = payload.logoUrl;
    }

    // Optional studio .glb drop-in override (if user uploads public/models/volt-male.glb or volt-female.glb)
    if (payload.modelUrl) {
        const loader = new GLTFLoader();
        loader.load(
            payload.modelUrl,
            (gltf) => {
                if (disposed || !currentChar) return;
                const model = gltf.scene;
                model.traverse((node) => {
                    if (node.isMesh) {
                        node.castShadow = true;
                        node.receiveShadow = true;
                    }
                });
                const box = new THREE.Box3().setFromObject(model);
                const size = box.getSize(new THREE.Vector3());
                const scale = size.y > 0 ? 1.82 / size.y : 1;
                model.scale.setScalar(scale);
                model.position.y = 0.02;
                // Keep podium, swap procedural body
                currentChar.root.remove(currentChar.rigs.bodyRoot);
                currentChar.root.add(model);
            },
            undefined,
            () => {
                // Keep procedural Volt character on load error
            },
        );
    }

    // Camera transition presets
    const setCameraPreset = (preset) => {
        controls.autoRotate = false;
        if (preset === 'front') {
            targetCamPos = new THREE.Vector3(0, 1.24, 3.45);
        } else if (preset === 'back') {
            targetCamPos = new THREE.Vector3(0, 1.24, -3.45);
        } else {
            targetCamPos = new THREE.Vector3(1.55, 1.52, 3.25);
        }
    };

    const setPose = (pose) => {
        activePose = ['idle', 'wave', 'flex'].includes(pose) ? pose : 'idle';
    };

    const setAutoRotate = (enabled) => {
        controls.autoRotate = Boolean(enabled);
    };

    const takeSnapshot = () => {
        renderer.render(scene, camera);
        const link = document.createElement('a');
        link.download = `volt-3d-${(payload.code || 'character').toLowerCase()}.png`;
        link.href = renderer.domElement.toDataURL('image/png');
        link.click();
    };

    // Smooth animation loop
    const clock = new THREE.Clock();
    const lerp = THREE.MathUtils.lerp;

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

        if (currentChar && currentChar.rigs) {
            const { bodyRoot, torsoPivot, headPivot, ponytailPivot, leftArm, rightArm, leftLeg, rightLeg } = currentChar.rigs;

            // Podium energy pulse
            currentChar.outerTickRing.rotation.z = t * 0.35;
            currentChar.glowRing.material.emissiveIntensity = 1.45 + Math.sin(t * 2.2) * 0.35;

            // Show dumbbells only in Flex/Lift pose
            const showWeights = activePose === 'flex';
            leftArm.dumbbell.visible = showWeights;
            rightArm.dumbbell.visible = showWeights;

            if (activePose === 'wave') {
                torsoPivot.position.y = 1.05 + Math.sin(t * 2.4) * 0.008;
                torsoPivot.rotation.z = lerp(torsoPivot.rotation.z, -0.05, 0.1);
                headPivot.rotation.z = lerp(headPivot.rotation.z, 0.06, 0.1);
                rightArm.shoulderPivot.rotation.z = lerp(rightArm.shoulderPivot.rotation.z, 2.35, 0.1);
                rightArm.shoulderPivot.rotation.x = lerp(rightArm.shoulderPivot.rotation.x, -0.15, 0.1);
                rightArm.elbowPivot.rotation.z = Math.sin(t * 7.5) * 0.28 + 0.25;
                rightArm.elbowPivot.rotation.x = lerp(rightArm.elbowPivot.rotation.x, -0.15, 0.1);
                leftArm.shoulderPivot.rotation.z = lerp(leftArm.shoulderPivot.rotation.z, -0.18, 0.1);
                leftArm.elbowPivot.rotation.x = lerp(leftArm.elbowPivot.rotation.x, -0.18, 0.1);
            } else if (activePose === 'flex') {
                const pump = Math.sin(t * 2.8) * 0.12;
                torsoPivot.position.y = 1.05 + Math.sin(t * 2.8) * 0.012;
                torsoPivot.rotation.z = lerp(torsoPivot.rotation.z, 0, 0.1);
                headPivot.rotation.z = lerp(headPivot.rotation.z, 0, 0.1);
                leftArm.shoulderPivot.rotation.z = lerp(leftArm.shoulderPivot.rotation.z, -1.45, 0.1);
                leftArm.shoulderPivot.rotation.x = lerp(leftArm.shoulderPivot.rotation.x, -0.25, 0.1);
                leftArm.elbowPivot.rotation.z = lerp(leftArm.elbowPivot.rotation.z, 0, 0.1);
                leftArm.elbowPivot.rotation.x = lerp(leftArm.elbowPivot.rotation.x, -1.45 + pump, 0.1);

                rightArm.shoulderPivot.rotation.z = lerp(rightArm.shoulderPivot.rotation.z, 1.45, 0.1);
                rightArm.shoulderPivot.rotation.x = lerp(rightArm.shoulderPivot.rotation.x, -0.25, 0.1);
                rightArm.elbowPivot.rotation.z = lerp(rightArm.elbowPivot.rotation.z, 0, 0.1);
                rightArm.elbowPivot.rotation.x = lerp(rightArm.elbowPivot.rotation.x, -1.45 + pump, 0.1);
            } else {
                // Idle athletic breathing stance
                const breath = Math.sin(t * 1.9);
                torsoPivot.position.y = (payload.gender === 'female' ? 1.05 : 1.07) + breath * 0.008;
                torsoPivot.rotation.z = lerp(torsoPivot.rotation.z, Math.sin(t * 0.8) * 0.015, 0.08);
                headPivot.rotation.z = lerp(headPivot.rotation.z, Math.sin(t * 0.65) * 0.025, 0.08);
                headPivot.rotation.y = Math.sin(t * 0.45) * 0.06;

                leftArm.shoulderPivot.rotation.z = lerp(leftArm.shoulderPivot.rotation.z, -0.18 + breath * 0.018, 0.08);
                leftArm.shoulderPivot.rotation.x = lerp(leftArm.shoulderPivot.rotation.x, 0.04, 0.08);
                leftArm.elbowPivot.rotation.z = lerp(leftArm.elbowPivot.rotation.z, 0, 0.08);
                leftArm.elbowPivot.rotation.x = lerp(leftArm.elbowPivot.rotation.x, -0.2, 0.08);

                rightArm.shoulderPivot.rotation.z = lerp(rightArm.shoulderPivot.rotation.z, 0.18 - breath * 0.018, 0.08);
                rightArm.shoulderPivot.rotation.x = lerp(rightArm.shoulderPivot.rotation.x, 0.04, 0.08);
                rightArm.elbowPivot.rotation.z = lerp(rightArm.elbowPivot.rotation.z, 0, 0.08);
                rightArm.elbowPivot.rotation.x = lerp(rightArm.elbowPivot.rotation.x, -0.2, 0.08);
            }

            if (ponytailPivot) {
                ponytailPivot.rotation.z = Math.sin(t * 2.1) * 0.07;
            }

            leftLeg.hipPivot.rotation.z = -0.055;
            rightLeg.hipPivot.rotation.z = 0.055;
            bodyRoot.position.y = 0.02;
        }

        controls.update();
        renderer.render(scene, camera);
    };

    animate();

    // Responsive ResizeObserver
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
        takeSnapshot,
        dispose() {
            disposed = true;
            if (rafId !== null) cancelAnimationFrame(rafId);
            ro.disconnect();
            controls.dispose();
            if (currentChar) {
                currentChar.dispose();
            }
            renderer.dispose();
            if (renderer.domElement.parentNode === container) {
                container.removeChild(renderer.domElement);
            }
        },
    };
}

window.VoltCharacter3D = { mount: mountVoltCharacter3D };
