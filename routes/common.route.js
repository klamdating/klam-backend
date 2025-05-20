const express = require('express')
const router = express.Router()
const validationRule = require('./../validations/common')
const { verifyToken,writeLog } = require('./../middlewares/middlewares')
const common = require('./../controllers/common.controller')

//router.get('/createRoom', [verifyToken,writeLog],common.createRoom);
//router.post('/roomAction', [verifyToken,writeLog],validationRule.validate('roomAction'),common.roomAction);
//router.get('/getActiveRooms', [verifyToken,writeLog],common.getActiveRooms);


router.post('/createStage', [verifyToken,writeLog], validationRule.validate('createStage'), common.createStage);
router.post('/joinStage', [verifyToken,writeLog], validationRule.validate('joinStage'), common.joinStage);
router.post('/leaveStage', [verifyToken,writeLog], validationRule.validate('leaveStage'), common.leaveStage);
router.get('/getStages', [verifyToken],writeLog,common.getStages);
router.post('/getTokenZego', [verifyToken,writeLog], validationRule.validate('getTokenZego'), common.getTokenZego);


module.exports = router
