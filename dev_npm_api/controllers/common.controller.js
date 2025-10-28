const { responseData } = require('./../helpers/responseData')
const commonService = require('../services/common.services')
module.exports = {
  createRoom: async (req, res) => {
    try {
      await commonService.createRoom(req, res)
    } catch (err) {
      const msg = err.message || 'SOMETHING_WENT_WRONG'
      return res.status(422).json(responseData(msg, {}, req))
    }
  },
  roomAction: async (req, res) => {
    try {
      await commonService.roomAction(req, res)
    } catch (err) {
      const msg = err.message || 'SOMETHING_WENT_WRONG'
      return res.status(422).json(responseData(msg, {}, req))
    }
  },
  getActiveRooms: async (req, res) => {
    try {
      await commonService.getActiveRooms(req, res)
    } catch (err) {
      const msg = err.message || 'SOMETHING_WENT_WRONG'
      return res.status(422).json(responseData(msg, {}, req))
    }
  },
  createStage: async (req, res) => {
    try {
      await commonService.createStage(req, res)
    } catch (err) {
      const msg = err.message || 'SOMETHING_WENT_WRONG'
      return res.status(422).json(responseData(msg, {}, req))
    }
  },
  joinStage: async (req, res) => {
    try {
      await commonService.joinStage(req, res)
    } catch (err) {
      const msg = err.message || 'SOMETHING_WENT_WRONG'
      return res.status(422).json(responseData(msg, {}, req))
    }
  },
  leaveStage: async (req, res) => {
    try {
      await commonService.leaveStage(req, res)
    } catch (err) {
      const msg = err.message || 'SOMETHING_WENT_WRONG'
      return res.status(422).json(responseData(msg, {}, req))
    }
  },
  getStages: async (req, res) => {
    try {
      await commonService.getStages(req, res)
    } catch (err) {
      const msg = err.message || 'SOMETHING_WENT_WRONG'
      return res.status(422).json(responseData(msg, {}, req))
    }
  },
  getTokenZego: async (req, res) => {
    try {
      await commonService.getTokenZego(req, res)
    } catch (err) {
      const msg = err.message || 'SOMETHING_WENT_WRONG'
      return res.status(422).json(responseData(msg, {}, req))
    }
  }
}
