const { DataTypes } = require('sequelize');
module.exports = (sequelize) => {
  const RoomUsers = sequelize.define(
    "room_users",
    {
      id: {
        type: DataTypes.INTEGER(11).UNSIGNED,
        primaryKey: true,
        autoIncrement: true,
      },
      room_id: {
        type: DataTypes.INTEGER(11).UNSIGNED,
	    	defaultValue: null,
      },
	  user_id: {
        type: DataTypes.INTEGER(11).UNSIGNED,
	    	defaultValue: null,
      },
      created_at: {
        type: DataTypes.DATE,
        defaultValue: DataTypes.NOW,
        allowNull: false,
      },
      updated_at: {
        type: DataTypes.DATE,
        defaultValue: DataTypes.NOW,
        allowNull: false,
      },
    },
    {
      engine: "InnoDB",
      charset: "utf8mb4",
      paranoid: true,
      timestamps: false,
    }
  );
  return RoomUsers;
};