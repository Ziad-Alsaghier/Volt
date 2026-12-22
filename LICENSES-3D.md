# 3D figure assets

The member figure is a rigged, clothed character from the Quaternius modular
character packs. Both files ship with their own skeleton, hair, clothing and a
24-clip animation set; the app plays the Idle clip and recolours the clothing
materials to the Volt kit. Nothing is fetched at runtime: both files are served
from the app's own `public/models` directory.

## Male figure

- **File:** `public/models/volt-athlete-male.glb`
- **Asset:** Quaternius, "Casual2" character, Ultimate Modular Men Pack (February 2022)
- **Source:** https://quaternius.com/packs/ultimatemodularcharacters.html
- **Direct download:** https://static.poly.pizza/90a9e2d4-053f-42f1-99a2-8f5e1180ea7f.glb (poly.pizza listing: https://poly.pizza/m/kZ3DmIoGip)
- **Licence:** CC0. The pack page carries the CC0 badge and states the pack is
  "free to use in personal and commercial projects". © Quaternius.

## Female figure

- **File:** `public/models/volt-athlete-female.glb`
- **Asset:** Quaternius, "Casual" character, Ultimate Modular Women Pack (February 2022)
- **Source:** https://quaternius.com/packs/ultimatemodularwomen.html
- **Direct download:** https://static.poly.pizza/ba7a1955-ea51-4cb9-a561-188bdef0a6c7.glb (poly.pizza listing: https://poly.pizza/m/qJ2gsTUBHL)
- **Licence:** Quaternius states the pack is "free to use in personal and commercial
  projects"; the CC0 badge is on the sister pack page above. © Quaternius.

## What we changed

- Clothing materials are recoloured at load to the Volt kit (`#17171F` fabric,
  `#101017` trousers, `#0B0B0F` shoes); skin, hair, eye and brow materials are
  left as authored.
- The meshes are deformed by a vertex shader from the member's own measurements
  (height, chest, waist, hips, shoulder, thigh, calf), so one asset serves every
  body shape.
- No mesh, texture or animation is edited on disk; the shipped `.glb` files are
  the unmodified pack downloads.

## Removed

- `public/models/volt-male.glb` (Ready Player Me avatar with headwear) and
  `public/models/volt-female.glb` (Mixamo-derived character) were removed: they
  did not match the product's look and could not be licensed for redistribution
  with confidence.
- The Blender Studio "Human Base Meshes" v1.4.1 (CC0) files built in December
  were dropped. Those bundles contain torso-and-arms shells for the realistic
  bodies, not a full clothed character, so the figure built from them could not
  carry a head, hands or clothing hems.
