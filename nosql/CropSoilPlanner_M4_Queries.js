// =====================================================================
// Crop Soil Planner | DBSYS32 Final Project | Milestone 4: NoSQL (MongoDB Atlas)
// File    : CropSoilPlanner_M4_Queries.js   (put it in /nosql)
// Data    : "recommendations" collection from the Milestone 2 NoSQL decision.
//           One document per field and target season, holding the generated crop
//           rotation recommendations and the explanation of each one.
// Source  : the 16 documents below follow the MySQL data of Milestone 3
//           (field_id, season_id, crop_id and rule_id are the MySQL ids) and
//           apply the same rotation rules as sp_recommend_crops.
// Run     : mongosh "<your Atlas connection string>" --file CropSoilPlanner_M4_Queries.js
//           or paste one numbered section at a time into mongosh (best for
//           taking one screenshot per query result).
// =====================================================================

// Select the database (Atlas creates it when the first document is inserted)
db = db.getSiblingDB("crop_soil_planner_nosql");

// Start clean so the script can be run again
db.recommendations.drop();

// ---------------------------------------------------------------------
// 1. INSERTMANY: 16 sample documents
//    - Embedded array of sub-documents: history_considered[]
//    - Embedded array inside an embedded array: recommendations[].reasons[]
//    - Embedded sub-document: summary { ... }
//    - Optional fields: user_id, status, reviewed_by, notes and chosen_crop_id
//      exist only in some documents; one has an empty history_considered list.
//    - field_id, target_season_id and crop_id are REFERENCES to MySQL rows.
// ---------------------------------------------------------------------
db.recommendations.insertMany([
  {
    field_id: 1,
    target_season_id: 10,
    target_season_name: "Dry 2026-27",
    generated_at: ISODate("2026-12-01T08:30:00Z"),
    history_considered: [
      { season_id: 9, season_name: "Wet 2026", crop_id: 1, crop: "Tomato", family: "Solanaceae" },
      { season_id: 8, season_name: "Dry 2025-26", crop_id: 4, crop: "Corn", family: "Poaceae" },
      { season_id: 7, season_name: "Wet 2025", crop_id: 8, crop: "Cabbage", family: "Brassicaceae" }
    ],
    recommendations: [
      { crop_id: 3, crop: "Chili Pepper", family: "Solanaceae", suitable: false,
        reasons: ["Tomato (Solanaceae) was planted 1 season(s) before the target season",
                  "Rule 2 \"Solanaceae 3-season rest\" requires a gap of 3 season(s)"] },
      { crop_id: 2, crop: "Eggplant", family: "Solanaceae", suitable: false,
        reasons: ["Tomato (Solanaceae) was planted 1 season(s) before the target season",
                  "Rule 2 \"Solanaceae 3-season rest\" requires a gap of 3 season(s)"] },
      { crop_id: 1, crop: "Tomato", family: "Solanaceae", suitable: false,
        reasons: ["Tomato (Solanaceae) was planted 1 season(s) before the target season",
                  "Rule 2 \"Solanaceae 3-season rest\" requires a gap of 3 season(s)"] },
      { crop_id: 8, crop: "Cabbage", family: "Brassicaceae", suitable: true,
        reasons: ["Cabbage (Brassicaceae) was planted 3 season(s) before the target season, beyond the required gap of 2",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 4, crop: "Corn", family: "Poaceae", suitable: true,
        reasons: ["Corn (Poaceae) was planted 2 season(s) before the target season, beyond the required gap of 1",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 12, crop: "Onion", family: "Amaryllidaceae", suitable: true,
        reasons: ["Amaryllidaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] }
    ],
    summary: { candidates_checked: 6, suitable_count: 3, blocked_count: 3 },
    user_id: 1,
    status: "reviewed",
    reviewed_by: 1,
    chosen_crop_id: 8
  },
  {
    field_id: 2,
    target_season_id: 10,
    target_season_name: "Dry 2026-27",
    generated_at: ISODate("2026-12-02T09:30:00Z"),
    history_considered: [
      { season_id: 9, season_name: "Wet 2026", crop_id: 4, crop: "Corn", family: "Poaceae" },
      { season_id: 8, season_name: "Dry 2025-26", crop_id: 6, crop: "Mung Bean", family: "Fabaceae" },
      { season_id: 7, season_name: "Wet 2025", crop_id: 1, crop: "Tomato", family: "Solanaceae" }
    ],
    recommendations: [
      { crop_id: 3, crop: "Chili Pepper", family: "Solanaceae", suitable: false,
        reasons: ["Tomato (Solanaceae) was planted 3 season(s) before the target season",
                  "Rule 2 \"Solanaceae 3-season rest\" requires a gap of 3 season(s)"] },
      { crop_id: 4, crop: "Corn", family: "Poaceae", suitable: false,
        reasons: ["Corn (Poaceae) was planted 1 season(s) before the target season",
                  "Rule 1 \"No same family in consecutive seasons\" requires a gap of 1 season(s)"] },
      { crop_id: 2, crop: "Eggplant", family: "Solanaceae", suitable: false,
        reasons: ["Tomato (Solanaceae) was planted 3 season(s) before the target season",
                  "Rule 2 \"Solanaceae 3-season rest\" requires a gap of 3 season(s)"] },
      { crop_id: 1, crop: "Tomato", family: "Solanaceae", suitable: false,
        reasons: ["Tomato (Solanaceae) was planted 3 season(s) before the target season",
                  "Rule 2 \"Solanaceae 3-season rest\" requires a gap of 3 season(s)"] },
      { crop_id: 13, crop: "Carrot", family: "Apiaceae", suitable: true,
        reasons: ["Apiaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 6, crop: "Mung Bean", family: "Fabaceae", suitable: true,
        reasons: ["Mung Bean (Fabaceae) was planted 2 season(s) before the target season, beyond the required gap of 1",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 9, crop: "Pechay", family: "Brassicaceae", suitable: true,
        reasons: ["Brassicaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 10, crop: "Squash", family: "Cucurbitaceae", suitable: true,
        reasons: ["Cucurbitaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] }
    ],
    summary: { candidates_checked: 8, suitable_count: 4, blocked_count: 4 },
    notes: "Farm manager asked to rest this field after a heavy-feeder crop."
  },
  {
    field_id: 3,
    target_season_id: 10,
    target_season_name: "Dry 2026-27",
    generated_at: ISODate("2026-12-03T010:30:00Z"),
    history_considered: [
      { season_id: 9, season_name: "Wet 2026", crop_id: 7, crop: "Peanut", family: "Fabaceae" },
      { season_id: 8, season_name: "Dry 2025-26", crop_id: 5, crop: "Rice", family: "Poaceae" }
    ],
    recommendations: [
      { crop_id: 6, crop: "Mung Bean", family: "Fabaceae", suitable: false,
        reasons: ["Peanut (Fabaceae) was planted 1 season(s) before the target season",
                  "Rule 1 \"No same family in consecutive seasons\" requires a gap of 1 season(s)"] },
      { crop_id: 7, crop: "Peanut", family: "Fabaceae", suitable: false,
        reasons: ["Peanut (Fabaceae) was planted 1 season(s) before the target season",
                  "Rule 1 \"No same family in consecutive seasons\" requires a gap of 1 season(s)"] },
      { crop_id: 13, crop: "Carrot", family: "Apiaceae", suitable: true,
        reasons: ["Apiaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 11, crop: "Cucumber", family: "Cucurbitaceae", suitable: true,
        reasons: ["Cucurbitaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 9, crop: "Pechay", family: "Brassicaceae", suitable: true,
        reasons: ["Brassicaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 5, crop: "Rice", family: "Poaceae", suitable: true,
        reasons: ["Rice (Poaceae) was planted 2 season(s) before the target season, beyond the required gap of 1",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 1, crop: "Tomato", family: "Solanaceae", suitable: true,
        reasons: ["Solanaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] }
    ],
    summary: { candidates_checked: 7, suitable_count: 5, blocked_count: 2 },
    user_id: 1
  },
  {
    field_id: 4,
    target_season_id: 10,
    target_season_name: "Dry 2026-27",
    generated_at: ISODate("2026-12-04T011:30:00Z"),
    history_considered: [
      { season_id: 9, season_name: "Wet 2026", crop_id: 8, crop: "Cabbage", family: "Brassicaceae" }
    ],
    recommendations: [
      { crop_id: 8, crop: "Cabbage", family: "Brassicaceae", suitable: false,
        reasons: ["Cabbage (Brassicaceae) was planted 1 season(s) before the target season",
                  "Rule 3 \"Brassicaceae 2-season rest\" requires a gap of 2 season(s)"] },
      { crop_id: 9, crop: "Pechay", family: "Brassicaceae", suitable: false,
        reasons: ["Cabbage (Brassicaceae) was planted 1 season(s) before the target season",
                  "Rule 3 \"Brassicaceae 2-season rest\" requires a gap of 2 season(s)"] },
      { crop_id: 4, crop: "Corn", family: "Poaceae", suitable: true,
        reasons: ["Poaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 16, crop: "Lettuce", family: "Asteraceae", suitable: true,
        reasons: ["Asteraceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 12, crop: "Onion", family: "Amaryllidaceae", suitable: true,
        reasons: ["Amaryllidaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] }
    ],
    summary: { candidates_checked: 5, suitable_count: 3, blocked_count: 2 },
    status: "reviewed",
    reviewed_by: 2
  },
  {
    field_id: 5,
    target_season_id: 10,
    target_season_name: "Dry 2026-27",
    generated_at: ISODate("2026-12-05T012:30:00Z"),
    history_considered: [
      { season_id: 9, season_name: "Wet 2026", crop_id: 10, crop: "Squash", family: "Cucurbitaceae" }
    ],
    recommendations: [
      { crop_id: 11, crop: "Cucumber", family: "Cucurbitaceae", suitable: false,
        reasons: ["Squash (Cucurbitaceae) was planted 1 season(s) before the target season",
                  "Rule 4 \"Cucurbitaceae 2-season rest\" requires a gap of 2 season(s)"] },
      { crop_id: 10, crop: "Squash", family: "Cucurbitaceae", suitable: false,
        reasons: ["Squash (Cucurbitaceae) was planted 1 season(s) before the target season",
                  "Rule 4 \"Cucurbitaceae 2-season rest\" requires a gap of 2 season(s)"] },
      { crop_id: 13, crop: "Carrot", family: "Apiaceae", suitable: true,
        reasons: ["Apiaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 3, crop: "Chili Pepper", family: "Solanaceae", suitable: true,
        reasons: ["Solanaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 7, crop: "Peanut", family: "Fabaceae", suitable: true,
        reasons: ["Fabaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 15, crop: "Sweet Potato", family: "Convolvulaceae", suitable: true,
        reasons: ["Convolvulaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] }
    ],
    summary: { candidates_checked: 6, suitable_count: 4, blocked_count: 2 },
    user_id: 2
  },
  {
    field_id: 6,
    target_season_id: 10,
    target_season_name: "Dry 2026-27",
    generated_at: ISODate("2026-12-06T013:30:00Z"),
    history_considered: [
      { season_id: 9, season_name: "Wet 2026", crop_id: 12, crop: "Onion", family: "Amaryllidaceae" },
      { season_id: 8, season_name: "Dry 2025-26", crop_id: 13, crop: "Carrot", family: "Apiaceae" }
    ],
    recommendations: [
      { crop_id: 13, crop: "Carrot", family: "Apiaceae", suitable: false,
        reasons: ["Carrot (Apiaceae) was planted 2 season(s) before the target season",
                  "Rule 6 \"Apiaceae 2-season rest\" requires a gap of 2 season(s)"] },
      { crop_id: 12, crop: "Onion", family: "Amaryllidaceae", suitable: false,
        reasons: ["Onion (Amaryllidaceae) was planted 1 season(s) before the target season",
                  "Rule 5 \"Amaryllidaceae 2-season rest\" requires a gap of 2 season(s)"] },
      { crop_id: 4, crop: "Corn", family: "Poaceae", suitable: true,
        reasons: ["Poaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 2, crop: "Eggplant", family: "Solanaceae", suitable: true,
        reasons: ["Solanaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 16, crop: "Lettuce", family: "Asteraceae", suitable: true,
        reasons: ["Asteraceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 6, crop: "Mung Bean", family: "Fabaceae", suitable: true,
        reasons: ["Fabaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 10, crop: "Squash", family: "Cucurbitaceae", suitable: true,
        reasons: ["Cucurbitaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] }
    ],
    summary: { candidates_checked: 7, suitable_count: 5, blocked_count: 2 },
    chosen_crop_id: 4
  },
  {
    field_id: 7,
    target_season_id: 10,
    target_season_name: "Dry 2026-27",
    generated_at: ISODate("2026-12-07T014:30:00Z"),
    history_considered: [
      { season_id: 9, season_name: "Wet 2026", crop_id: 15, crop: "Sweet Potato", family: "Convolvulaceae" }
    ],
    recommendations: [
      { crop_id: 15, crop: "Sweet Potato", family: "Convolvulaceae", suitable: false,
        reasons: ["Sweet Potato (Convolvulaceae) was planted 1 season(s) before the target season",
                  "Rule 8 \"Convolvulaceae 2-season rest\" requires a gap of 2 season(s)"] },
      { crop_id: 8, crop: "Cabbage", family: "Brassicaceae", suitable: true,
        reasons: ["Brassicaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 4, crop: "Corn", family: "Poaceae", suitable: true,
        reasons: ["Poaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 12, crop: "Onion", family: "Amaryllidaceae", suitable: true,
        reasons: ["Amaryllidaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] }
    ],
    summary: { candidates_checked: 4, suitable_count: 3, blocked_count: 1 },
    user_id: 3,
    status: "reviewed",
    reviewed_by: 3,
    notes: "Farm manager asked to rest this field after a heavy-feeder crop."
  },
  {
    field_id: 8,
    target_season_id: 10,
    target_season_name: "Dry 2026-27",
    generated_at: ISODate("2026-12-08T015:30:00Z"),
    history_considered: [
      { season_id: 9, season_name: "Wet 2026", crop_id: 14, crop: "Okra", family: "Malvaceae" }
    ],
    recommendations: [
      { crop_id: 14, crop: "Okra", family: "Malvaceae", suitable: false,
        reasons: ["Okra (Malvaceae) was planted 1 season(s) before the target season",
                  "Rule 7 \"Malvaceae 2-season rest\" requires a gap of 2 season(s)"] },
      { crop_id: 4, crop: "Corn", family: "Poaceae", suitable: true,
        reasons: ["Poaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 11, crop: "Cucumber", family: "Cucurbitaceae", suitable: true,
        reasons: ["Cucurbitaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 16, crop: "Lettuce", family: "Asteraceae", suitable: true,
        reasons: ["Asteraceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 7, crop: "Peanut", family: "Fabaceae", suitable: true,
        reasons: ["Fabaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] }
    ],
    summary: { candidates_checked: 5, suitable_count: 4, blocked_count: 1 }
  },
  {
    field_id: 9,
    target_season_id: 10,
    target_season_name: "Dry 2026-27",
    generated_at: ISODate("2026-12-01T016:30:00Z"),
    history_considered: [
      { season_id: 9, season_name: "Wet 2026", crop_id: 3, crop: "Chili Pepper", family: "Solanaceae" }
    ],
    recommendations: [
      { crop_id: 3, crop: "Chili Pepper", family: "Solanaceae", suitable: false,
        reasons: ["Chili Pepper (Solanaceae) was planted 1 season(s) before the target season",
                  "Rule 2 \"Solanaceae 3-season rest\" requires a gap of 3 season(s)"] },
      { crop_id: 2, crop: "Eggplant", family: "Solanaceae", suitable: false,
        reasons: ["Chili Pepper (Solanaceae) was planted 1 season(s) before the target season",
                  "Rule 2 \"Solanaceae 3-season rest\" requires a gap of 3 season(s)"] },
      { crop_id: 1, crop: "Tomato", family: "Solanaceae", suitable: false,
        reasons: ["Chili Pepper (Solanaceae) was planted 1 season(s) before the target season",
                  "Rule 2 \"Solanaceae 3-season rest\" requires a gap of 3 season(s)"] },
      { crop_id: 6, crop: "Mung Bean", family: "Fabaceae", suitable: true,
        reasons: ["Fabaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 14, crop: "Okra", family: "Malvaceae", suitable: true,
        reasons: ["Malvaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 5, crop: "Rice", family: "Poaceae", suitable: true,
        reasons: ["Poaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 10, crop: "Squash", family: "Cucurbitaceae", suitable: true,
        reasons: ["Cucurbitaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 15, crop: "Sweet Potato", family: "Convolvulaceae", suitable: true,
        reasons: ["Convolvulaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] }
    ],
    summary: { candidates_checked: 8, suitable_count: 5, blocked_count: 3 },
    user_id: 5
  },
  {
    field_id: 10,
    target_season_id: 10,
    target_season_name: "Dry 2026-27",
    generated_at: ISODate("2026-12-02T08:30:00Z"),
    history_considered: [
      { season_id: 9, season_name: "Wet 2026", crop_id: 16, crop: "Lettuce", family: "Asteraceae" }
    ],
    recommendations: [
      { crop_id: 16, crop: "Lettuce", family: "Asteraceae", suitable: false,
        reasons: ["Lettuce (Asteraceae) was planted 1 season(s) before the target season",
                  "Rule 9 \"Asteraceae 2-season rest\" requires a gap of 2 season(s)"] },
      { crop_id: 13, crop: "Carrot", family: "Apiaceae", suitable: true,
        reasons: ["Apiaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 2, crop: "Eggplant", family: "Solanaceae", suitable: true,
        reasons: ["Solanaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 6, crop: "Mung Bean", family: "Fabaceae", suitable: true,
        reasons: ["Fabaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] }
    ],
    summary: { candidates_checked: 4, suitable_count: 3, blocked_count: 1 },
    status: "reviewed",
    reviewed_by: 6
  },
  {
    field_id: 1,
    target_season_id: 9,
    target_season_name: "Wet 2026",
    generated_at: ISODate("2026-06-01T09:15:00Z"),
    history_considered: [
      { season_id: 8, season_name: "Dry 2025-26", crop_id: 4, crop: "Corn", family: "Poaceae" },
      { season_id: 7, season_name: "Wet 2025", crop_id: 8, crop: "Cabbage", family: "Brassicaceae" }
    ],
    recommendations: [
      { crop_id: 8, crop: "Cabbage", family: "Brassicaceae", suitable: false,
        reasons: ["Cabbage (Brassicaceae) was planted 2 season(s) before the target season",
                  "Rule 3 \"Brassicaceae 2-season rest\" requires a gap of 2 season(s)"] },
      { crop_id: 4, crop: "Corn", family: "Poaceae", suitable: false,
        reasons: ["Corn (Poaceae) was planted 1 season(s) before the target season",
                  "Rule 1 \"No same family in consecutive seasons\" requires a gap of 1 season(s)"] },
      { crop_id: 9, crop: "Pechay", family: "Brassicaceae", suitable: false,
        reasons: ["Cabbage (Brassicaceae) was planted 2 season(s) before the target season",
                  "Rule 3 \"Brassicaceae 2-season rest\" requires a gap of 2 season(s)"] },
      { crop_id: 5, crop: "Rice", family: "Poaceae", suitable: false,
        reasons: ["Corn (Poaceae) was planted 1 season(s) before the target season",
                  "Rule 1 \"No same family in consecutive seasons\" requires a gap of 1 season(s)"] },
      { crop_id: 3, crop: "Chili Pepper", family: "Solanaceae", suitable: true,
        reasons: ["Solanaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 11, crop: "Cucumber", family: "Cucurbitaceae", suitable: true,
        reasons: ["Cucurbitaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 15, crop: "Sweet Potato", family: "Convolvulaceae", suitable: true,
        reasons: ["Convolvulaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] }
    ],
    summary: { candidates_checked: 7, suitable_count: 3, blocked_count: 4 },
    user_id: 1
  },
  {
    field_id: 2,
    target_season_id: 9,
    target_season_name: "Wet 2026",
    generated_at: ISODate("2026-06-02T09:15:00Z"),
    history_considered: [
      { season_id: 8, season_name: "Dry 2025-26", crop_id: 6, crop: "Mung Bean", family: "Fabaceae" },
      { season_id: 7, season_name: "Wet 2025", crop_id: 1, crop: "Tomato", family: "Solanaceae" }
    ],
    recommendations: [
      { crop_id: 3, crop: "Chili Pepper", family: "Solanaceae", suitable: false,
        reasons: ["Tomato (Solanaceae) was planted 2 season(s) before the target season",
                  "Rule 2 \"Solanaceae 3-season rest\" requires a gap of 3 season(s)"] },
      { crop_id: 2, crop: "Eggplant", family: "Solanaceae", suitable: false,
        reasons: ["Tomato (Solanaceae) was planted 2 season(s) before the target season",
                  "Rule 2 \"Solanaceae 3-season rest\" requires a gap of 3 season(s)"] },
      { crop_id: 6, crop: "Mung Bean", family: "Fabaceae", suitable: false,
        reasons: ["Mung Bean (Fabaceae) was planted 1 season(s) before the target season",
                  "Rule 1 \"No same family in consecutive seasons\" requires a gap of 1 season(s)"] },
      { crop_id: 1, crop: "Tomato", family: "Solanaceae", suitable: false,
        reasons: ["Tomato (Solanaceae) was planted 2 season(s) before the target season",
                  "Rule 2 \"Solanaceae 3-season rest\" requires a gap of 3 season(s)"] },
      { crop_id: 4, crop: "Corn", family: "Poaceae", suitable: true,
        reasons: ["Poaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 11, crop: "Cucumber", family: "Cucurbitaceae", suitable: true,
        reasons: ["Cucurbitaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 14, crop: "Okra", family: "Malvaceae", suitable: true,
        reasons: ["Malvaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 5, crop: "Rice", family: "Poaceae", suitable: true,
        reasons: ["Poaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 10, crop: "Squash", family: "Cucurbitaceae", suitable: true,
        reasons: ["Cucurbitaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] }
    ],
    summary: { candidates_checked: 9, suitable_count: 5, blocked_count: 4 }
  },
  {
    field_id: 3,
    target_season_id: 9,
    target_season_name: "Wet 2026",
    generated_at: ISODate("2026-06-03T09:15:00Z"),
    history_considered: [
      { season_id: 8, season_name: "Dry 2025-26", crop_id: 5, crop: "Rice", family: "Poaceae" }
    ],
    recommendations: [
      { crop_id: 4, crop: "Corn", family: "Poaceae", suitable: false,
        reasons: ["Rice (Poaceae) was planted 1 season(s) before the target season",
                  "Rule 1 \"No same family in consecutive seasons\" requires a gap of 1 season(s)"] },
      { crop_id: 5, crop: "Rice", family: "Poaceae", suitable: false,
        reasons: ["Rice (Poaceae) was planted 1 season(s) before the target season",
                  "Rule 1 \"No same family in consecutive seasons\" requires a gap of 1 season(s)"] },
      { crop_id: 3, crop: "Chili Pepper", family: "Solanaceae", suitable: true,
        reasons: ["Solanaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 11, crop: "Cucumber", family: "Cucurbitaceae", suitable: true,
        reasons: ["Cucurbitaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 15, crop: "Sweet Potato", family: "Convolvulaceae", suitable: true,
        reasons: ["Convolvulaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] }
    ],
    summary: { candidates_checked: 5, suitable_count: 3, blocked_count: 2 },
    user_id: 1,
    status: "reviewed",
    reviewed_by: 1
  },
  {
    field_id: 6,
    target_season_id: 9,
    target_season_name: "Wet 2026",
    generated_at: ISODate("2026-06-04T09:15:00Z"),
    history_considered: [
      { season_id: 8, season_name: "Dry 2025-26", crop_id: 13, crop: "Carrot", family: "Apiaceae" }
    ],
    recommendations: [
      { crop_id: 13, crop: "Carrot", family: "Apiaceae", suitable: false,
        reasons: ["Carrot (Apiaceae) was planted 1 season(s) before the target season",
                  "Rule 6 \"Apiaceae 2-season rest\" requires a gap of 2 season(s)"] },
      { crop_id: 3, crop: "Chili Pepper", family: "Solanaceae", suitable: true,
        reasons: ["Solanaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 7, crop: "Peanut", family: "Fabaceae", suitable: true,
        reasons: ["Fabaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 10, crop: "Squash", family: "Cucurbitaceae", suitable: true,
        reasons: ["Cucurbitaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 15, crop: "Sweet Potato", family: "Convolvulaceae", suitable: true,
        reasons: ["Convolvulaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] }
    ],
    summary: { candidates_checked: 5, suitable_count: 4, blocked_count: 1 }
  },
  {
    field_id: 4,
    target_season_id: 9,
    target_season_name: "Wet 2026",
    generated_at: ISODate("2026-06-05T09:15:00Z"),
    history_considered: [],
    recommendations: [
      { crop_id: 3, crop: "Chili Pepper", family: "Solanaceae", suitable: true,
        reasons: ["Solanaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 11, crop: "Cucumber", family: "Cucurbitaceae", suitable: true,
        reasons: ["Cucurbitaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 7, crop: "Peanut", family: "Fabaceae", suitable: true,
        reasons: ["Fabaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 15, crop: "Sweet Potato", family: "Convolvulaceae", suitable: true,
        reasons: ["Convolvulaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] }
    ],
    summary: { candidates_checked: 4, suitable_count: 4, blocked_count: 0 },
    user_id: 2
  },
  {
    field_id: 5,
    target_season_id: 9,
    target_season_name: "Wet 2026",
    generated_at: ISODate("2026-06-01T09:15:00Z"),
    history_considered: [],
    recommendations: [
      { crop_id: 2, crop: "Eggplant", family: "Solanaceae", suitable: true,
        reasons: ["Solanaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 6, crop: "Mung Bean", family: "Fabaceae", suitable: true,
        reasons: ["Fabaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] },
      { crop_id: 14, crop: "Okra", family: "Malvaceae", suitable: true,
        reasons: ["Malvaceae has no earlier planting in this field's history",
                  "Rule 1 (no same family in consecutive seasons) passed"] }
    ],
    summary: { candidates_checked: 3, suitable_count: 3, blocked_count: 0 },
    status: "reviewed",
    reviewed_by: 2
  }
]);

// One snapshot per field and target season (matches the Milestone 2 decision)
db.recommendations.createIndex({ field_id: 1, target_season_id: 1 }, { unique: true });

print("Documents inserted: " + db.recommendations.countDocuments());


// ---------------------------------------------------------------------
// 2. FIND: filter + comparison operator ($gt) + logical operator ($and)
//    Dry 2026-27 snapshots in which at least one crop was blocked.
// ---------------------------------------------------------------------
printjson(
  db.recommendations.find(
    { $and: [ { target_season_id: 10 }, { "summary.blocked_count": { $gt: 0 } } ] },
    { _id: 0, field_id: 1, target_season_id: 1, summary: 1 }
  ).toArray()
);

// ---------------------------------------------------------------------
// 3. FIND: filter + comparison operator ($lt) + logical operator ($or)
//    Wet 2026 snapshots OR snapshots with fewer than 4 suitable crops.
// ---------------------------------------------------------------------


// ---------------------------------------------------------------------
// 4. FIND on the embedded array: snapshots where a Solanaceae crop was NOT suitable
//    ($elemMatch checks both conditions on the same array element)
// ---------------------------------------------------------------------
printjson(
  db.recommendations.find(
    { recommendations: { $elemMatch: { family: "Solanaceae", suitable: false } } },
    { _id: 0, field_id: 1, target_season_id: 1, "history_considered.crop": 1 }
  ).toArray()
);

// ---------------------------------------------------------------------
// 5. FIND on a field only some documents have (flexible schema)
//    Snapshots that have no "status" field yet.
// ---------------------------------------------------------------------
printjson(
  db.recommendations.find(
    { status: { $exists: false } },
    { _id: 0, field_id: 1, target_season_id: 1, status: 1 }
  ).toArray()
);

// ---------------------------------------------------------------------
// 6. SORT: newest snapshot first, then by field number
// ---------------------------------------------------------------------
printjson(
  db.recommendations.find(
    {},
    { _id: 0, field_id: 1, target_season_id: 1, generated_at: 1 }
  ).sort({ generated_at: -1, field_id: 1 }).toArray()
);

// ---------------------------------------------------------------------
// 7. LIMIT + SKIP (pagination): page 2 with 5 documents per page
//    page 1 = skip(0), page 2 = skip(5), page 3 = skip(10) ...
// ---------------------------------------------------------------------
printjson(
  db.recommendations.find(
    {},
    { _id: 0, field_id: 1, target_season_id: 1, generated_at: 1 }
  ).sort({ field_id: 1, target_season_id: 1 }).skip(5).limit(5).toArray()
);

// ---------------------------------------------------------------------
// 8. UPDATEONE: the manager applied Corn (crop 4) on North Plot A (field 1), Dry 2026-27
// ---------------------------------------------------------------------
printjson(
  db.recommendations.updateOne(
    { field_id: 1, target_season_id: 10 },
    { $set: { status: "applied", chosen_crop_id: 4 } }
  )
);
printjson(
  db.recommendations.findOne(
    { field_id: 1, target_season_id: 10 },
    { _id: 0, field_id: 1, target_season_id: 1, status: 1, chosen_crop_id: 1 }
  )
);

// ---------------------------------------------------------------------
// 9. UPDATEMANY: Wet 2026 is over, so archive every Wet 2026 snapshot without a status
// ---------------------------------------------------------------------
printjson(
  db.recommendations.updateMany(
    { target_season_id: 9, status: { $exists: false } },
    { $set: { status: "archived" } }
  )
);
printjson(
  db.recommendations.find(
    { status: "archived" },
    { _id: 0, field_id: 1, target_season_id: 1, status: 1 }
  ).toArray()
);

// ---------------------------------------------------------------------
// 10. DELETEONE: remove the archived Wet 2026 snapshot of West Plot D (field 4)
// ---------------------------------------------------------------------
print("Before delete: " + db.recommendations.countDocuments());
printjson(
  db.recommendations.deleteOne({ field_id: 4, target_season_id: 9, status: "archived" })
);
print("After delete: " + db.recommendations.countDocuments());
