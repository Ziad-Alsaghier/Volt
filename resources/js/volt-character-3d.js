import * as THREE from 'three';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';

/**
 * Volt Athletic Figure — parametric 3D gym member.
 *
 * The figure is generated from the member's real measurements (height, neck,
 * shoulders, chest, waist, hips, thigh, calf) plus muscle/fat mass. There is no
 * downloaded avatar and no network request: every mesh is built in the browser.
 * Male and female members share the same proportional system but use their own
 * base silhouette, kit and hair.
 */

const KIT = {
    fabric: '#15151A',
    fabricAlt: '#101015',
    fabricSheen: '#1E1E25',
    trim: '#E01B1B',
    shoe: '#17171C',
    sole: '#E01B1B',
    hair: '#1A1416',
    hairAlt: '#2A1D1C',
    skin: '#D9A07A',
    skinAlt: '#C58B68',
};

const clamp = (value, min, max) => Math.min(max, Math.max(min, value));
const num = (value) => (Number.isFinite(Number(value)) ? Number(value) : 0);

/**
 * Turns raw member measurements into the metre-level dimensions every mesh is
 * built from. Missing values fall back to anthropometric ratios of the values
 * that are present, so a member with only height and weight still gets a sane,
 * non-broken body.
 */
export function figureDimensions(measurements, gender) {
    const female = gender === 'female';
    const m = measurements || {};

    const heightCm = clamp(num(m.height_cm) || (female ? 165 : 178), 140, 215);
    const weightKg = clamp(num(m.weight_kg) || (female ? 62 : 78), 35, 190);
    const chestCm = clamp(num(m.chest_cm) || (female ? 88 : 102), 60, 170);
    const waistCm = clamp(num(m.waist_cm) || (female ? 68 : 82), 45, 170);
    const hipsCm = clamp(num(m.hips_cm) || (female ? 96 : 98), 60, 180);
    const neckCm = clamp(num(m.neck_cm) || heightCm * (female ? 0.205 : 0.215), 26, 55);
    const shoulderCm = clamp(num(m.shoulder_cm) || chestCm * (female ? 0.435 : 0.45), 30, 60);
    const thighCm = clamp(num(m.thigh_cm) || hipsCm * (female ? 0.6 : 0.58), 38, 92);
    const calfCm = clamp(num(m.calf_cm) || thighCm * (female ? 0.6 : 0.67), 24, 58);
    const muscleKg = clamp(num(m.muscle_mass_kg) || (female ? 24 : 36), 10, 90);
    const fatPct = clamp(num(m.body_fat_pct) || (female ? 24 : 15), 3, 55);

    const H = heightCm / 100;

    // How far this member sits from the reference athlete of the same sex.
    const muscleIdx = clamp((muscleKg - (female ? 24 : 36)) / 24, -1, 1);
    const fatIdx = clamp((fatPct - (female ? 24 : 15)) / 22, -1, 1);
    const limbBulk = clamp(1 + muscleIdx * 0.07 + fatIdx * 0.06, 0.88, 1.14);
    const torsoDepth = clamp(1 + fatIdx * 0.07 + muscleIdx * 0.02, 0.9, 1.16);

    // Girth (cm) to ellipse half-axes (m). Breadth/depth factors follow body
    // cross-section research: a chest is wider than it is deep, a calf rounder.
    const halfW = (cm, factor) => (cm * factor) / 200;
    const halfD = (cm, factor) => (cm * factor) / 200;

    const chestW = halfW(chestCm, 0.315);
    const chestD = halfD(chestCm, 0.225) * torsoDepth;
    const waistW = halfW(waistCm, 0.335);
    const waistD = halfD(waistCm, 0.245) * torsoDepth;
    const hipW = halfW(hipsCm, 0.35);
    const hipD = halfD(hipsCm, 0.235) * torsoDepth;
    const neckR = halfW(neckCm, 0.305);
    const shoulderHalf = halfW(shoulderCm, 1);

    const thighR = ((thighCm / (Math.PI * 2)) / 100) * limbBulk;
    const calfR = ((calfCm / (Math.PI * 2)) / 100) * limbBulk;
    const upperArmR = chestCm * 0.00055 * limbBulk * (female ? 0.95 : 1);
    const foreArmR = upperArmR * (female ? 0.78 : 0.82);
    const wristR = foreArmR * 0.56;

    // Vertical landmarks, in metres above the podium.
    const headH = H * 0.121;
    const chinY = H - headH;
    const neckY = H * 0.822;
    const shoulderY = H * 0.806;
    const chestY = H * 0.735;
    const waistY = H * 0.625;
    const hipY = H * 0.52;
    const crotchY = H * 0.468;
    const kneeY = H * 0.282;
    const ankleY = H * 0.042;

    return {
        female,
        heightCm,
        weightKg,
        H,
        chestCm,
        waistCm,
        hipsCm,
        neckCm,
        shoulderCm,
        thighCm,
        calfCm,
        muscleKg,
        fatPct,
        chestW,
        chestD,
        waistW,
        waistD,
        hipW,
        hipD,
        neckR,
        shoulderHalf,
        thighR,
        calfR,
        upperArmR,
        foreArmR,
        wristR,
        headH,
        chinY,
        neckY,
        shoulderY,
        chestY,
        waistY,
        hipY,
        crotchY,
        kneeY,
        ankleY,
        shoulderX: shoulderHalf * 0.86,
        hipX: hipW * 0.52,
        upperArmLen: shoulderY - (shoulderY - H * 0.625) * 1,
        elbowY: H * 0.618,
        wristY: H * 0.478,
        limbBulk,
    };
}

/**
 * Builds a closed, smooth lofted surface from horizontal elliptical rings.
 * Rings are Catmull-Rom interpolated so the torso reads as one continuous
 * surface instead of stacked tubes.
 */
function loft(rings, radialSegments = 48, smoothing = 4) {
    const sampled = [];
    for (let i = 0; i < rings.length - 1; i += 1) {
        const p0 = rings[Math.max(0, i - 1)];
        const p1 = rings[i];
        const p2 = rings[i + 1];
        const p3 = rings[Math.min(rings.length - 1, i + 2)];
        const steps = i === rings.length - 2 ? smoothing + 1 : smoothing;
        for (let s = 0; s < steps; s += 1) {
            const t = s / smoothing;
            const t2 = t * t;
            const t3 = t2 * t;
            const cr = (a, b, c, d) => 0.5 * (2 * b + (-a + c) * t + (2 * a - 5 * b + 4 * c - d) * t2 + (-a + 3 * b - 3 * c + d) * t3);
            sampled.push({
                y: cr(p0.y, p1.y, p2.y, p3.y),
                rx: Math.max(0.004, cr(p0.rx, p1.rx, p2.rx, p3.rx)),
                rz: Math.max(0.004, cr(p0.rz, p1.rz, p2.rz, p3.rz)),
                cz: cr(p0.cz || 0, p1.cz || 0, p2.cz || 0, p3.cz || 0),
            });
        }
    }
    sampled.push({ ...rings[rings.length - 1] });

    const positions = [];
    const uvs = [];
    const indices = [];
    const rows = sampled.length;

    for (let r = 0; r < rows; r += 1) {
        const ring = sampled[r];
        for (let a = 0; a <= radialSegments; a += 1) {
            const theta = (a / radialSegments) * Math.PI * 2;
            positions.push(
                Math.sin(theta) * ring.rx,
                ring.y,
                Math.cos(theta) * ring.rz + (ring.cz || 0),
            );
            uvs.push(a / radialSegments, r / (rows - 1));
        }
    }

    for (let r = 0; r < rows - 1; r += 1) {
        for (let a = 0; a < radialSegments; a += 1) {
            const i0 = r * (radialSegments + 1) + a;
            const i1 = i0 + 1;
            const i2 = i0 + radialSegments + 1;
            const i3 = i2 + 1;
            indices.push(i0, i1, i2, i1, i3, i2);
        }
    }

    // Caps so the silhouette stays solid when seen from below or above.
    const capTop = positions.length / 3;
    const top = sampled[rows - 1];
    positions.push(0, top.y, top.cz || 0);
    uvs.push(0.5, 1);
    const capBottom = positions.length / 3;
    const bottom = sampled[0];
    positions.push(0, bottom.y, bottom.cz || 0);
    uvs.push(0.5, 0);
    for (let a = 0; a < radialSegments; a += 1) {
        const base = (rows - 1) * (radialSegments + 1);
        indices.push(base + a, base + a + 1, capTop);
        indices.push(a, capBottom, a + 1);
    }

    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
    geometry.setAttribute('uv', new THREE.Float32BufferAttribute(uvs, 2));
    geometry.setIndex(indices);
    geometry.computeVertexNormals();
    return geometry;
}

/** Tapered limb segment built along -Y, so a joint rotation poses it naturally. */
function limb(length, radiusTop, radiusMid, radiusBottom, segments = 28, bulgeAt = 0.3) {
    // Rings are listed bottom to top so the lofted surface faces outward.
    const rings = [
        { y: -length, rx: radiusBottom, rz: radiusBottom * 0.96 },
        { y: -length * bulgeAt, rx: radiusMid, rz: radiusMid * 0.96 },
        { y: 0, rx: radiusTop, rz: radiusTop * 0.94 },
    ];
    return loft(rings, segments, 5);
}

/** Rounded ellipsoid used for heads, joints, hands and deltoids. */
function ellipsoid(rx, ry, rz, widthSegments = 24, heightSegments = 18) {
    const geometry = new THREE.SphereGeometry(1, widthSegments, heightSegments);
    geometry.scale(rx, ry, rz);
    return geometry;
}

/** Chest emblem: the Volt lightning mark, drawn as a transparent decal. */
function buildEmblemTexture(accent = KIT.trim) {
    const canvas = document.createElement('canvas');
    canvas.width = 512;
    canvas.height = 512;
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, 512, 512);

    ctx.fillStyle = accent;
    ctx.beginPath();
    ctx.moveTo(330, 40);
    ctx.lineTo(120, 300);
    ctx.lineTo(232, 300);
    ctx.lineTo(176, 470);
    ctx.lineTo(392, 210);
    ctx.lineTo(272, 210);
    ctx.closePath();
    ctx.fill();

    ctx.textAlign = 'center';
    ctx.fillStyle = '#FFFFFF';
    ctx.font = '900 96px "Barlow Condensed", "Inter", Arial, sans-serif';
    ctx.fillText('VOLT', 256, 508);

    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    texture.anisotropy = 4;
    texture.needsUpdate = true;
    return texture;
}

function createMaterials(accent) {
    const standard = (color, roughness, metalness = 0.02, extra = {}) =>
        new THREE.MeshStandardMaterial({ color, roughness, metalness, ...extra });

    return {
        skin: standard(KIT.skin, 0.62, 0.02),
        skinShade: standard(KIT.skinAlt, 0.66, 0.02),
        hair: standard(KIT.hair, 0.55, 0.05),
        fabric: standard(KIT.fabric, 0.74, 0.08),
        fabricAlt: standard(KIT.fabricAlt, 0.78, 0.06),
        trim: standard(accent, 0.42, 0.16, { emissive: new THREE.Color(accent), emissiveIntensity: 0.12 }),
        shoe: standard(KIT.shoe, 0.5, 0.14),
        sole: standard(KIT.sole, 0.55, 0.1, { emissive: new THREE.Color(KIT.sole), emissiveIntensity: 0.08 }),
        eye: standard('#141418', 0.35, 0.1),
    };
}

/**
 * Builds one complete figure for the given dimensions. Every mesh is generated
 * here, so the same code produces a 165cm female member and a 195cm male member.
 */
/**
 * Builds one complete figure for the given dimensions. Every mesh is generated
 * here, so the same code produces a 165cm female member and a 195cm male member.
 * Clothing shells are sampled from the same torso profile as the body, offset
 * outward, so a large chest can never poke through the kit.
 */
function buildFigure(dims, materials) {
    const group = new THREE.Group();
    const joints = {};
    const geometries = [];

    const add = (geometry, material, parent = group) => {
        geometries.push(geometry);
        const mesh = new THREE.Mesh(geometry, material);
        mesh.castShadow = true;
        mesh.receiveShadow = true;
        parent.add(mesh);
        return mesh;
    };

    const d = dims;
    const pad = 0.016;
    const torsoY0 = d.hipY - 0.04;
    const torsoY1 = d.neckY - 0.01;
    const torsoSpan = torsoY1 - torsoY0;

    const control = [
        { t: 0.0, rx: d.hipW * 0.97, rz: d.hipD * 0.97, cz: -0.004 },
        { t: 0.2, rx: (d.hipW + d.waistW) / 2, rz: (d.hipD + d.waistD) / 2, cz: 0 },
        { t: 0.38, rx: d.waistW, rz: d.waistD, cz: 0.004 },
        { t: 0.64, rx: d.chestW, rz: d.chestD, cz: 0.01 },
        { t: 0.84, rx: d.chestW * 0.95, rz: d.chestD * 0.86, cz: 0.006 },
        { t: 0.93, rx: d.shoulderHalf * 0.74, rz: d.chestD * 0.7, cz: 0 },
        { t: 1.0, rx: d.neckR * 1.5, rz: d.neckR * 1.45, cz: 0 },
    ];

    const at = (t) => {
        const clamped = clamp(t, 0, 1);
        let i = 0;
        while (i < control.length - 2 && clamped > control[i + 1].t) i += 1;
        const a = control[i];
        const b = control[i + 1];
        const f = (clamped - a.t) / Math.max(1e-6, b.t - a.t);
        return {
            rx: a.rx + (b.rx - a.rx) * f,
            rz: a.rz + (b.rz - a.rz) * f,
            cz: a.cz + (b.cz - a.cz) * f,
        };
    };

    const profileRings = (t0, t1, steps, offset = 0) => {
        const rings = [];
        for (let i = 0; i <= steps; i += 1) {
            const t = t0 + (t1 - t0) * (i / steps);
            const r = at(t);
            rings.push({
                y: torsoY0 + t * torsoSpan,
                rx: r.rx + offset,
                rz: r.rz + offset,
                cz: r.cz,
            });
        }
        return rings;
    };

    const tOf = (y) => (y - torsoY0) / torsoSpan;

    // ── Torso ────────────────────────────────────────────────────────────
    add(loft(profileRings(0, 1, 16), 48, 3), materials.skin);

    // ── Neck & head ──────────────────────────────────────────────────────
    const neckLen = d.chinY - d.neckY + 0.035;
    const neck = add(limb(neckLen, d.neckR * 0.96, d.neckR, d.neckR * 1.04, 24, 0.4), materials.skin);
    neck.position.set(0, d.neckY + 0.02, 0.004);

    const headR = d.headH * 0.5;
    const headRings = [
        { y: d.chinY - 0.005, rx: headR * 0.34, rz: headR * 0.4 },
        { y: d.chinY + d.headH * 0.16, rx: headR * 0.58, rz: headR * 0.66 },
        { y: d.chinY + d.headH * 0.42, rx: headR * 0.8, rz: headR * 0.84 },
        { y: d.chinY + d.headH * 0.72, rx: headR * 0.79, rz: headR * 0.8 },
        { y: d.chinY + d.headH * 0.94, rx: headR * 0.5, rz: headR * 0.54 },
        { y: d.chinY + d.headH * 1.0, rx: headR * 0.22, rz: headR * 0.24 },
    ];
    add(loft(headRings, 40, 3), materials.skin);

    // Hair: a shell over the crown, from the hairline up.
    const hairRings = [
        { y: d.chinY + d.headH * 0.5, rx: headR * 0.793, rz: headR * 0.828 },
        { y: d.chinY + d.headH * 0.72, rx: headR * 0.788, rz: headR * 0.795 },
        { y: d.chinY + d.headH * 0.95, rx: headR * 0.52, rz: headR * 0.56 },
        { y: d.chinY + d.headH * 1.02, rx: headR * 0.22, rz: headR * 0.24 },
    ];
    add(loft(hairRings, 36, 3), materials.hair);

    if (d.female) {
        const bun = add(ellipsoid(headR * 0.32, headR * 0.3, headR * 0.32, 20, 14), materials.hair);
        bun.position.set(0, d.chinY + d.headH * 0.6, -headR * 0.78);
        const nape = add(ellipsoid(headR * 0.6, headR * 0.42, headR * 0.34, 22, 14), materials.hair);
        nape.position.set(0, d.chinY + d.headH * 0.36, -headR * 0.4);
    }

    // Eyes: two small recesses so the head reads as a face, not a blank egg.
    [-1, 1].forEach((side) => {
        const eye = add(ellipsoid(headR * 0.095, headR * 0.055, headR * 0.04, 14, 10), materials.eye);
        eye.position.set(side * headR * 0.29, d.chinY + d.headH * 0.6, headR * 0.73);
    });

    // ── Shoulders & arms ─────────────────────────────────────────────────
    const upperArmLen = d.shoulderY - 0.03 - d.elbowY;
    const foreArmLen = d.elbowY - d.wristY;

    joints.arms = {};
    [-1, 1].forEach((side) => {
        const shoulder = new THREE.Group();
        shoulder.position.set(side * d.shoulderX, d.shoulderY - 0.03, 0);
        group.add(shoulder);

        const deltoid = add(ellipsoid(d.upperArmR * 1.18, d.upperArmR * 1.24, d.upperArmR * 1.12, 22, 16), materials.skin);
        deltoid.position.set(0, 0.004, 0);

        add(limb(upperArmLen + 0.02, d.upperArmR * 1.02, d.upperArmR * 0.94, d.upperArmR * 0.8, 24, 0.35), materials.skin, shoulder);

        const elbow = new THREE.Group();
        elbow.position.set(0, -upperArmLen, 0);
        shoulder.add(elbow);

        add(limb(foreArmLen + 0.02, d.foreArmR, d.foreArmR * 0.98, d.wristR, 24, 0.35), materials.skin, elbow);

        const hand = add(ellipsoid(d.wristR * 1.2, d.wristR * 2.6, d.wristR * 0.78, 18, 12), materials.skin, elbow);
        hand.position.set(0, -foreArmLen - d.wristR * 1.9, 0.006);

        joints.arms[side > 0 ? 'right' : 'left'] = { shoulder, elbow };
    });

    // ── Hips & legs ──────────────────────────────────────────────────────
    const thighLen = d.hipY - d.kneeY;
    const calfLen = d.kneeY - d.ankleY;

    joints.legs = {};
    [-1, 1].forEach((side) => {
        const hip = new THREE.Group();
        hip.position.set(side * d.hipX, d.hipY, 0);
        group.add(hip);

        add(limb(thighLen + 0.02, d.thighR * 1.04, d.thighR * 0.92, d.thighR * 0.64, 26, 0.4), materials.skin, hip);

        const knee = new THREE.Group();
        knee.position.set(0, -thighLen, 0);
        hip.add(knee);

        const calf = add(limb(calfLen + 0.04, d.thighR * 0.74, d.calfR, d.calfR * 0.44, 26, 0.3), materials.skin, knee);
        calf.position.y = 0.035;

        const ankle = new THREE.Group();
        ankle.position.set(0, -calfLen, 0);
        knee.add(ankle);

        const foot = add(new THREE.BoxGeometry(0.1, 0.064, 0.24), materials.shoe, ankle);
        foot.position.set(0, -0.01, 0.062);

        const sole = add(new THREE.BoxGeometry(0.106, 0.018, 0.25), materials.sole, ankle);
        sole.position.set(0, -0.046, 0.062);

        const ankleCollar = add(ellipsoid(0.045, 0.032, 0.05, 16, 12), materials.shoe, ankle);
        ankleCollar.position.set(0, 0.012, 0.01);

        joints.legs[side > 0 ? 'right' : 'left'] = { hip, knee, ankle };
    });

    // ── Kit ──────────────────────────────────────────────────────────────
    const kit = new THREE.Group();
    group.add(kit);
    joints.kit = kit;

    if (d.female) {
        // Crop tank, ending just under the bust.
        add(loft(profileRings(tOf(d.chestY - 0.06), tOf(d.neckY - 0.016), 8, pad), 44, 4), materials.fabric, kit);

        // Bust shaping under the tank.
        [-1, 1].forEach((side) => {
            const bust = add(ellipsoid(d.chestW * 0.32, d.chestD * 0.36, d.chestD * 0.32, 20, 14), materials.fabric, kit);
            bust.position.set(side * d.chestW * 0.34, d.chestY - 0.015, d.chestD * 0.6);
        });

        // Straps over the shoulders.
        [-1, 1].forEach((side) => {
            const strap = add(new THREE.BoxGeometry(d.shoulderHalf * 0.15, (d.neckY - d.chestY) * 0.62, 0.014), materials.fabric, kit);
            strap.position.set(side * d.chestW * 0.55, d.chestY + (d.neckY - d.chestY) * 0.4, d.chestD * 0.5);
            strap.rotation.x = -0.24;
        });

        // Leggings: waistband, then a tube down each leg.
        add(loft(profileRings(0, tOf(d.waistY + 0.02), 6, pad * 0.9), 44, 4), materials.fabricAlt, kit);

        [-1, 1].forEach((side) => {
            const leg = add(
                loft([
                    { y: -(thighLen + calfLen * 0.85), rx: d.calfR * 0.74, rz: d.calfR * 0.72 },
                    { y: -thighLen, rx: d.calfR * 1.06, rz: d.calfR * 1.02 },
                    { y: -thighLen * 0.5, rx: d.thighR * 0.88, rz: d.thighR * 0.85 },
                    { y: 0.02, rx: d.thighR * 1.1, rz: d.thighR * 1.06 },
                ], 30, 4),
                materials.fabricAlt,
                kit,
            );
            leg.position.set(side * d.hipX, d.crotchY + 0.02, 0);

            const stripe = add(new THREE.BoxGeometry(0.007, (thighLen + calfLen * 0.85) * 0.9, 0.012), materials.trim, kit);
            stripe.position.set(side * (d.hipX + d.thighR * 0.94), d.crotchY - (thighLen + calfLen * 0.85) * 0.44, 0);
        });
    } else {
        // Training tee with short sleeves.
        add(loft(profileRings(tOf(d.hipY + 0.07), tOf(d.neckY - 0.016), 10, pad), 44, 4), materials.fabric, kit);

        [-1, 1].forEach((side) => {
            const shoulder = joints.arms[side > 0 ? 'right' : 'left'].shoulder;
            const sleeve = add(
                loft([
                    { y: -upperArmLen * 0.42, rx: d.upperArmR * 1.2, rz: d.upperArmR * 1.16 },
                    { y: 0.0, rx: d.upperArmR * 1.34, rz: d.upperArmR * 1.3 },
                    { y: 0.05, rx: d.upperArmR * 1.06, rz: d.upperArmR * 1.02 },
                ], 24, 4),
                materials.fabric,
                shoulder,
            );
            sleeve.position.set(0, 0, 0);
            const hem = add(new THREE.TorusGeometry(d.upperArmR * 1.2, 0.005, 8, 26), materials.trim, shoulder);
            hem.rotation.x = Math.PI / 2;
            hem.position.set(0, -upperArmLen * 0.42, 0);
        });

        // Shorts: waistband down over the hips and past the crotch, then a leg
        // on each thigh so the shorts never sit inside the legs.
        add(loft(profileRings(0, tOf(d.waistY + 0.015), 6, pad * 0.9), 44, 4), materials.fabricAlt, kit);

        add(
            loft([
                { y: d.crotchY - 0.045, rx: d.hipW * 1.1 + pad, rz: d.hipD * 1.04 + pad },
                { y: d.crotchY - 0.005, rx: d.hipW * 1.12 + pad, rz: d.hipD * 1.06 + pad },
                { y: d.crotchY + 0.075, rx: d.hipW * 1.02 + pad, rz: d.hipD * 1.02 + pad },
            ], 40, 4),
            materials.fabricAlt,
            kit,
        );

        [-1, 1].forEach((side) => {
            const shortLeg = add(
                loft([
                    { y: -thighLen * 0.36, rx: d.thighR * 1.06, rz: d.thighR * 1.02 },
                    { y: 0.03, rx: d.thighR * 1.2, rz: d.thighR * 1.16 },
                ], 28, 4),
                materials.fabricAlt,
                kit,
            );
            shortLeg.position.set(side * d.hipX, d.crotchY + 0.06, 0);

            const stripe = add(new THREE.BoxGeometry(0.007, thighLen * 0.32, 0.014), materials.trim, kit);
            stripe.position.set(side * (d.hipX + d.thighR * 1.02), d.crotchY - thighLen * 0.16, 0);
        });
    }

    // ── Chest emblem ─────────────────────────────────────────────────────
    const emblemWidth = Math.min(d.chestW * 1.45, d.female ? 0.19 : 0.22);
    const emblemGeo = new THREE.PlaneGeometry(emblemWidth, emblemWidth, 12, 12);
    const emblemPositions = emblemGeo.attributes.position;
    for (let i = 0; i < emblemPositions.count; i += 1) {
        const x = emblemPositions.getX(i);
        emblemPositions.setZ(i, -((x / (emblemWidth / 2)) ** 2) * d.chestD * 0.45);
    }
    emblemGeo.computeVertexNormals();
    geometries.push(emblemGeo);

    const emblem = new THREE.Mesh(emblemGeo, materials.emblem);
    emblem.position.set(0, d.chestY + 0.005, at(tOf(d.chestY)).rz + pad + 0.004);
    kit.add(emblem);

    return { group, joints, geometries };
}

/**
 * Mounts the Volt athletic figure: a measurement-driven 3D gym member built
 * from primitives, lit in the panel's obsidian studio, with three poses, camera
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
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.1;
    renderer.domElement.setAttribute('role', 'img');
    renderer.domElement.setAttribute('aria-label', options.ariaLabel || '3D member figure');

    container.innerHTML = '';
    container.appendChild(renderer.domElement);

    const scene = new THREE.Scene();

    const camera = new THREE.PerspectiveCamera(34, width / height, 0.1, 40);
    camera.position.set(0.3, 1.1, 3.7);

    const controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.06;
    controls.target.set(0, 0.95, 0);
    controls.minDistance = 1.5;
    controls.maxDistance = 5.2;
    controls.maxPolarAngle = Math.PI * 0.52;
    controls.minPolarAngle = Math.PI * 0.14;
    controls.enablePan = false;
    controls.enabled = interactive;
    controls.autoRotate = Boolean(options.autoRotate);
    controls.autoRotateSpeed = 1.1;

    // ─── Studio lighting, matching the panel's obsidian stage ────────────
    scene.add(new THREE.HemisphereLight('#FFFFFF', '#16161A', 1.15));

    const keyLight = new THREE.DirectionalLight('#FFFFFF', 2.1);
    keyLight.position.set(2.2, 4.0, 3.2);
    keyLight.castShadow = true;
    keyLight.shadow.mapSize.width = 1024;
    keyLight.shadow.mapSize.height = 1024;
    keyLight.shadow.bias = -0.0006;
    scene.add(keyLight);

    const fillLight = new THREE.DirectionalLight('#D8E6FF', 0.85);
    fillLight.position.set(-2.6, 2.2, 2.0);
    scene.add(fillLight);

    const rimLight = new THREE.PointLight(new THREE.Color(accent), 6.0, 9);
    rimLight.position.set(0, 1.85, -2.0);
    scene.add(rimLight);

    const underGlow = new THREE.PointLight(new THREE.Color(accent), 2.2, 3.2);
    underGlow.position.set(0, 0.18, 0.45);
    scene.add(underGlow);

    // ─── Podium ──────────────────────────────────────────────────────────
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

    // ─── Figure ──────────────────────────────────────────────────────────
    const emblemTexture = buildEmblemTexture(accent);
    const materials = createMaterials(accent);
    materials.emblem = new THREE.MeshBasicMaterial({
        map: emblemTexture,
        transparent: true,
        depthWrite: false,
    });

    const stage = new THREE.Group();
    scene.add(stage);

    let figure = null;
    let joints = null;
    let dims = figureDimensions(payload.measurements, gender);
    let currentMeasurements = { ...(payload.measurements || {}) };
    let activePose = ['idle', 'wave', 'flex'].includes(options.pose) ? options.pose : 'idle';
    let disposed = false;
    let rafId = null;
    let targetCamPos = null;
    let rebuildQueued = false;

    const disposeFigure = () => {
        if (!figure) return;
        figure.geometries.forEach((geometry) => geometry.dispose());
        stage.remove(figure.group);
        figure = null;
        joints = null;
    };

    const poseTargets = (pose) => {
        switch (pose) {
            case 'wave':
                return { rightOut: 2.3, rightFwd: 0.12, rightForeZ: 0.25, leftOut: 0.12, leftFwd: 0.02, leftForeZ: -0.08, wave: true };
            case 'flex':
                return { rightOut: 1.42, rightFwd: -0.16, rightForeZ: 1.62, leftOut: 1.42, leftFwd: -0.16, leftForeZ: 1.62, wave: false };
            default:
                return { rightOut: 0.15, rightFwd: 0.02, rightForeZ: -0.1, leftOut: 0.15, leftFwd: 0.02, leftForeZ: -0.1, wave: false };
        }
    };

    const applyPose = (t, immediate = false) => {
        if (!joints) return;
        const target = poseTargets(activePose);
        const ease = immediate ? 1 : 0.09;
        const blend = (current, goal) => current + (goal - current) * ease;

        const { right, left } = joints.arms;

        right.shoulder.rotation.z = blend(right.shoulder.rotation.z, target.rightOut);
        right.shoulder.rotation.x = blend(right.shoulder.rotation.x, target.rightFwd);
        left.shoulder.rotation.z = blend(left.shoulder.rotation.z, -target.leftOut);
        left.shoulder.rotation.x = blend(left.shoulder.rotation.x, target.leftFwd);

        const wave = target.wave ? Math.sin(t * 6.2) * 0.34 : 0;
        right.elbow.rotation.z = blend(right.elbow.rotation.z, target.rightForeZ + wave);
        right.elbow.rotation.x = blend(right.elbow.rotation.x, activePose === 'flex' ? -0.35 : -0.12);
        left.elbow.rotation.z = blend(left.elbow.rotation.z, -target.leftForeZ);
        left.elbow.rotation.x = blend(left.elbow.rotation.x, activePose === 'flex' ? -0.35 : -0.12);

        // Breathing and a slow weight shift keep the figure alive without a rig.
        const breathe = Math.sin(t * 1.7);
        joints.kit.position.y = breathe * 0.0015;
        if (joints.head) {
            joints.head.rotation.y = Math.sin(t * 0.45) * 0.07;
            joints.head.rotation.x = Math.sin(t * 0.7) * 0.02;
        }
        stage.rotation.y = Math.sin(t * 0.28) * 0.012;
    };

    const build = () => {
        disposeFigure();
        dims = figureDimensions(currentMeasurements, gender);
        figure = buildFigure(dims, materials);
        joints = figure.joints;
        joints.head = figure.group.children.find((child) => child.geometry && child.geometry.type === 'SphereGeometry') || null;
        stage.add(figure.group);

        // Plant the shoes on the podium whatever the proportions are.
        const box = new THREE.Box3().setFromObject(figure.group);
        if (Number.isFinite(box.min.y)) {
            figure.group.position.y = -box.min.y;
        }
        controls.target.set(0, dims.H * 0.55, 0);
        applyPose(0, true);
    };

    build();

    const rebuild = (measurements) => {
        currentMeasurements = { ...currentMeasurements, ...(measurements || {}) };
        if (rebuildQueued) return;
        rebuildQueued = true;
        requestAnimationFrame(() => {
            rebuildQueued = false;
            if (!disposed) build();
        });
    };

    const setPose = (pose) => {
        activePose = ['idle', 'wave', 'flex'].includes(pose) ? pose : 'idle';
    };

    const setCameraPreset = (preset) => {
        controls.autoRotate = false;
        const y = dims.H * 0.55;
        if (preset === 'front') {
            targetCamPos = new THREE.Vector3(0, y, 3.6);
        } else if (preset === 'back') {
            targetCamPos = new THREE.Vector3(0, y, -3.6);
        } else {
            targetCamPos = new THREE.Vector3(1.5, y + 0.28, 3.4);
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

        applyPose(t);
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
            }
        }
    });
    observer.observe(container);

    if (typeof options.onLoaded === 'function') {
        requestAnimationFrame(() => options.onLoaded());
    }

    return {
        setPose,
        setCameraPreset,
        setAutoRotate,
        updateMeasurements: rebuild,
        getDimensions: () => dims,
        takeSnapshot,
        dispose() {
            disposed = true;
            if (rafId !== null) cancelAnimationFrame(rafId);
            observer.disconnect();
            controls.dispose();
            disposeFigure();
            Object.values(materials).forEach((material) => {
                if (material.map) material.map.dispose();
                material.dispose();
            });
            emblemTexture.dispose();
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
