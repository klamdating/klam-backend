const { body } = require("express-validator");
const { validatorMiddleware } = require("./../helpers/helper");

module.exports.validate = (method) => {
  switch (method) {
    case "roomAction": {
      return [
        body("roomId")
          .notEmpty()
          .withMessage("Room Id is empty."),
        body("actionType")
          .notEmpty()
          .withMessage("Action type is empty."),
        validatorMiddleware,
      ];
    }
    case "createStage": {
      return [
        body("title")
          .notEmpty()
          .withMessage("Title is empty."),
        validatorMiddleware,
      ];
    }
    case "joinStage": {
      return [
        body("liveStreamId")
          .notEmpty()
          .withMessage("Live Stream id is empty."),
        validatorMiddleware,
      ];
    }
    case "leaveStage": {
      return [
        body("liveStreamId")
          .notEmpty()
          .withMessage("Live Stream id is empty."),
        validatorMiddleware,
      ];
    }
    case "getTokenZego": {
      return [
        body("userId")
          .notEmpty()
          .withMessage("User id is required."),
        body("roomId")
          .notEmpty()
          .withMessage("Room id is required."),
        validatorMiddleware,
      ];
    }
  }
}